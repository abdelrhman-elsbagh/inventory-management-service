<?php

namespace App\Application\DTOs;

final class TransferStockResult
{
    public function __construct(
        public readonly int $transferId,
        public readonly int $fromWarehouseId,
        public readonly int $toWarehouseId,
        public readonly int $inventoryItemId,
        public readonly int $quantity,
    ) {
    }
}

