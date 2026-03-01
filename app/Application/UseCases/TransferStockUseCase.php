<?php

namespace App\Application\UseCases;

use App\Application\DTOs\TransferStockCommand;
use App\Application\DTOs\TransferStockResult;
use App\Application\UseCases\Ports\StockRepository;
use App\Application\UseCases\Ports\StockTransferRepository;
use App\Domain\Inventory\Entities\Stock as DomainStock;
use App\Domain\Inventory\Entities\StockTransfer as DomainStockTransfer;
use App\Domain\Inventory\Events\LowStockDetected;
use App\Domain\Inventory\ValueObjects\IdempotencyKey;
use App\Domain\Inventory\ValueObjects\InventoryItemId;
use App\Domain\Inventory\ValueObjects\Quantity;
use App\Domain\Inventory\ValueObjects\WarehouseId;
use App\Infrastructure\Cache\WarehouseInventoryCache;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class TransferStockUseCase
{
    public function __construct(
        private readonly StockRepository $stockRepository,
        private readonly StockTransferRepository $transferRepository,
        private readonly WarehouseInventoryCache $warehouseInventoryCache,
    ) {
    }

    public function execute(TransferStockCommand $command): TransferStockResult
    {
        return DB::transaction(function () use ($command): TransferStockResult {
            if ($command->idempotencyKey !== null) {
                $existing = $this->transferRepository->findByIdempotencyKey($command->idempotencyKey);
                if ($existing) {
                    return new TransferStockResult(
                        transferId: (int) $existing->id,
                        fromWarehouseId: (int) $existing->from_warehouse_id,
                        toWarehouseId: (int) $existing->to_warehouse_id,
                        inventoryItemId: (int) $existing->inventory_item_id,
                        quantity: (int) $existing->quantity,
                    );
                }
            }

            $fromId = new WarehouseId($command->fromWarehouseId);
            $toId = new WarehouseId($command->toWarehouseId);
            $itemId = new InventoryItemId($command->inventoryItemId);
            $qty = new Quantity($command->quantity);
            $idempotencyKey = $command->idempotencyKey ? new IdempotencyKey($command->idempotencyKey) : null;

            $domainTransfer = new DomainStockTransfer(
                fromWarehouseId: $fromId,
                toWarehouseId: $toId,
                inventoryItemId: $itemId,
                quantity: $qty,
                idempotencyKey: $idempotencyKey,
            );

            $source = $this->stockRepository->lockForUpdate($fromId->toInt(), $itemId->toInt());
            $destination = $this->stockRepository->lockOrCreateForUpdate($toId->toInt(), $itemId->toInt());

            if (app()->environment('testing')) {
                $delayUs = (int) env('INVENTORY_TRANSFER_TEST_DELAY_US', 0);
                if ($delayUs > 0) {
                    usleep($delayUs);
                }
            }

            $sourceDomain = new DomainStock(
                warehouseId: $fromId,
                inventoryItemId: $itemId,
                quantity: $source ? new Quantity((int) $source->quantity) : Quantity::zero(),
            );

            $destinationDomain = new DomainStock(
                warehouseId: $toId,
                inventoryItemId: $itemId,
                quantity: new Quantity((int) $destination->quantity),
            );

            $events = $sourceDomain->decrease($domainTransfer->quantity, (int) config('inventory.low_stock_threshold'));
            $destinationDomain->increase($domainTransfer->quantity);

            if (!$source) {
                // If there is no stock row, we still enforce "cannot exceed available".
                // The decrease() call above would have thrown InsufficientStock.
                throw new \RuntimeException('Unreachable: missing source stock row without exception.');
            }

            $source->quantity = $sourceDomain->quantity()->toInt();
            $destination->quantity = $destinationDomain->quantity()->toInt();

            $this->stockRepository->save($source);
            $this->stockRepository->save($destination);

            try {
                $transfer = $this->transferRepository->create([
                    'from_warehouse_id' => $fromId->toInt(),
                    'to_warehouse_id' => $toId->toInt(),
                    'inventory_item_id' => $itemId->toInt(),
                    'quantity' => $qty->toInt(),
                    'idempotency_key' => $idempotencyKey?->toString(),
                ]);
            } catch (QueryException $e) {
                if ($command->idempotencyKey !== null) {
                    $existing = $this->transferRepository->findByIdempotencyKey($command->idempotencyKey);
                    if ($existing) {
                        return new TransferStockResult(
                            transferId: (int) $existing->id,
                            fromWarehouseId: (int) $existing->from_warehouse_id,
                            toWarehouseId: (int) $existing->to_warehouse_id,
                            inventoryItemId: (int) $existing->inventory_item_id,
                            quantity: (int) $existing->quantity,
                        );
                    }
                }

                throw $e;
            }

            DB::afterCommit(function () use ($fromId, $toId, $events): void {
                $this->warehouseInventoryCache->forget($fromId->toInt());
                $this->warehouseInventoryCache->forget($toId->toInt());

                foreach ($events as $event) {
                    if ($event instanceof LowStockDetected) {
                        event($event);
                    } else {
                        event($event);
                    }
                }
            });

            return new TransferStockResult(
                transferId: (int) $transfer->id,
                fromWarehouseId: $fromId->toInt(),
                toWarehouseId: $toId->toInt(),
                inventoryItemId: $itemId->toInt(),
                quantity: $qty->toInt(),
            );
        });
    }
}

