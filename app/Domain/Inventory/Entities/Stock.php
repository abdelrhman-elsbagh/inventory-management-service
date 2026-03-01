<?php

namespace App\Domain\Inventory\Entities;

use App\Domain\Inventory\Events\LowStockDetected;
use App\Domain\Inventory\Exceptions\InsufficientStock;
use App\Domain\Inventory\ValueObjects\InventoryItemId;
use App\Domain\Inventory\ValueObjects\Quantity;
use App\Domain\Inventory\ValueObjects\WarehouseId;

final class Stock
{
    public function __construct(
        public readonly WarehouseId $warehouseId,
        public readonly InventoryItemId $inventoryItemId,
        private Quantity $quantity,
    ) {
    }

    public function quantity(): Quantity
    {
        return $this->quantity;
    }

    /**
     * @return array<int, object> Domain events
     */
    public function decrease(Quantity $by, ?int $lowStockThreshold = null): array
    {
        $available = $this->quantity->toInt();
        $requested = $by->toInt();

        if ($requested <= 0) {
            throw new \InvalidArgumentException('Decrease quantity must be greater than zero.');
        }

        if ($requested > $available) {
            throw new InsufficientStock(
                warehouseId: $this->warehouseId,
                inventoryItemId: $this->inventoryItemId,
                availableQuantity: $available,
                requestedQuantity: $requested,
            );
        }

        $previous = $available;
        $this->quantity = $this->quantity->subtract($by);
        $new = $this->quantity->toInt();

        if (
            $lowStockThreshold !== null
            && $previous > $lowStockThreshold
            && $new <= $lowStockThreshold
        ) {
            return [
                new LowStockDetected(
                    warehouseId: $this->warehouseId,
                    inventoryItemId: $this->inventoryItemId,
                    previousQuantity: $previous,
                    newQuantity: $new,
                    threshold: $lowStockThreshold,
                ),
            ];
        }

        return [];
    }

    public function increase(Quantity $by): void
    {
        $delta = $by->toInt();
        if ($delta <= 0) {
            throw new \InvalidArgumentException('Increase quantity must be greater than zero.');
        }

        $this->quantity = $this->quantity->add($by);
    }
}

