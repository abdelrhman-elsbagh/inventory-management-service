<?php

namespace App\Infrastructure\Repositories;

use App\Application\UseCases\Ports\StockRepository;
use App\Infrastructure\Persistence\Eloquent\Models\Stock;

class EloquentStockRepository implements StockRepository
{
    public function lockForUpdate(int $warehouseId, int $inventoryItemId): ?Stock
    {
        return Stock::query()
            ->where('warehouse_id', $warehouseId)
            ->where('inventory_item_id', $inventoryItemId)
            ->lockForUpdate()
            ->first();
    }

    public function lockOrCreateForUpdate(int $warehouseId, int $inventoryItemId): Stock
    {
        $locked = $this->lockForUpdate($warehouseId, $inventoryItemId);
        if ($locked) {
            return $locked;
        }

        Stock::query()->create([
            'warehouse_id' => $warehouseId,
            'inventory_item_id' => $inventoryItemId,
            'quantity' => 0,
        ]);

        return $this->lockForUpdate($warehouseId, $inventoryItemId)
            ?? throw new \RuntimeException('Failed to lock or create stock row.');
    }

    public function save(Stock $stock): void
    {
        $stock->save();
    }
}

