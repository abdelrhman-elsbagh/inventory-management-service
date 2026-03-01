<?php

namespace App\Domain\Inventory\Exceptions;

use App\Domain\Inventory\ValueObjects\WarehouseId;

class SameWarehouseTransferNotAllowed extends DomainInvariantViolation
{
    public function __construct(public readonly WarehouseId $warehouseId)
    {
        parent::__construct('Cannot transfer stock to the same warehouse.');
    }
}

