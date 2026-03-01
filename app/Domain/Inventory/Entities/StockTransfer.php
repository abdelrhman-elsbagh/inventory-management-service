<?php

namespace App\Domain\Inventory\Entities;

use App\Domain\Inventory\Exceptions\SameWarehouseTransferNotAllowed;
use App\Domain\Inventory\ValueObjects\IdempotencyKey;
use App\Domain\Inventory\ValueObjects\InventoryItemId;
use App\Domain\Inventory\ValueObjects\Quantity;
use App\Domain\Inventory\ValueObjects\WarehouseId;

final class StockTransfer
{
    public function __construct(
        public readonly WarehouseId $fromWarehouseId,
        public readonly WarehouseId $toWarehouseId,
        public readonly InventoryItemId $inventoryItemId,
        public readonly Quantity $quantity,
        public readonly ?IdempotencyKey $idempotencyKey,
    ) {
        if ($this->fromWarehouseId->equals($this->toWarehouseId)) {
            throw new SameWarehouseTransferNotAllowed($this->fromWarehouseId);
        }

        if ($this->quantity->toInt() <= 0) {
            throw new \InvalidArgumentException('Transfer quantity must be greater than zero.');
        }
    }
}

