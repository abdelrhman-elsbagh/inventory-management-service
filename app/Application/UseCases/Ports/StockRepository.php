<?php

namespace App\Application\UseCases\Ports;

use App\Infrastructure\Persistence\Eloquent\Models\Stock;

interface StockRepository
{
    public function lockForUpdate(int $warehouseId, int $inventoryItemId): ?Stock;

    public function lockOrCreateForUpdate(int $warehouseId, int $inventoryItemId): Stock;

    public function save(Stock $stock): void;
}

