<?php

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Inventory\ValueObjects\InventoryItemId;
use App\Domain\Inventory\ValueObjects\WarehouseId;

class InsufficientStock extends DomainInvariantViolation
{
    public function __construct(
        public readonly WarehouseId $warehouseId,
        public readonly InventoryItemId $inventoryItemId,
        public readonly int $availableQuantity,
        public readonly int $requestedQuantity,
    ) {
        parent::__construct('Transfer quantity exceeds available stock.');
    }
}

