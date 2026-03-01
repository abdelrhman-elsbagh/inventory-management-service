<?php

namespace App\Interfaces\Http\Controllers;

use App\Application\DTOs\TransferStockCommand;
use App\Application\UseCases\TransferStockUseCase;
use App\Interfaces\Http\Requests\TransferStockRequest;
use App\Interfaces\Http\Responses\SuccessResponse;
use Illuminate\Http\JsonResponse;

class StockTransferController
{
    public function __construct(private readonly TransferStockUseCase $useCase)
    {
    }

    public function __invoke(TransferStockRequest $request): JsonResponse
    {
        /** @var array{from_warehouse_id:int,to_warehouse_id:int,inventory_item_id:int,quantity:int,idempotency_key?:string|null} $data */
        $data = $request->validated();

        $result = $this->useCase->execute(new TransferStockCommand(
            fromWarehouseId: (int) $data['from_warehouse_id'],
            toWarehouseId: (int) $data['to_warehouse_id'],
            inventoryItemId: (int) $data['inventory_item_id'],
            quantity: (int) $data['quantity'],
            idempotencyKey: array_key_exists('idempotency_key', $data) ? $data['idempotency_key'] : null,
        ));

        return SuccessResponse::make([
            'id' => $result->transferId,
            'from_warehouse_id' => $result->fromWarehouseId,
            'to_warehouse_id' => $result->toWarehouseId,
            'inventory_item_id' => $result->inventoryItemId,
            'quantity' => $result->quantity,
        ], 201);
    }
}

