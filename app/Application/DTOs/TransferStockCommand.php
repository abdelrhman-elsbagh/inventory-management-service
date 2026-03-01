<?php

namespace App\Application\DTOs;

final class TransferStockCommand
{
    public function __construct(
        public readonly int $fromWarehouseId,
        public readonly int $toWarehouseId,
        public readonly int $inventoryItemId,
        public readonly int $quantity,
        public readonly ?string $idempotencyKey,
    ) {
    }
}

