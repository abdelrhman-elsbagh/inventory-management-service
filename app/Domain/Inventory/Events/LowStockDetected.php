<?php

namespace App\Domain\Inventory\Events;

use App\Domain\Inventory\ValueObjects\InventoryItemId;
use App\Domain\Inventory\ValueObjects\WarehouseId;

final class LowStockDetected
{
    public function __construct(
        public readonly WarehouseId $warehouseId,
        public readonly InventoryItemId $inventoryItemId,
        public readonly int $previousQuantity,
        public readonly int $newQuantity,
        public readonly int $threshold,
    ) {
    }
}

