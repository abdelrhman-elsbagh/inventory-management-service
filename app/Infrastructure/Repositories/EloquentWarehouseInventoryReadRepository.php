<?php

namespace App\Infrastructure\Repositories;

use App\Application\UseCases\Ports\WarehouseInventoryReadRepository;
use Illuminate\Support\Facades\DB;

class EloquentWarehouseInventoryReadRepository implements WarehouseInventoryReadRepository
{
    public function getWarehouseInventory(int $warehouseId): array
    {
        /** @var array<int, array{inventory_item_id:int, sku:string, name:string, price_cents:int, quantity:int}> $rows */
        $rows = DB::table('stocks')
            ->join('inventory_items', 'inventory_items.id', '=', 'stocks.inventory_item_id')
            ->where('stocks.warehouse_id', $warehouseId)
            ->orderBy('inventory_items.name')
            ->get([
                'inventory_items.id as inventory_item_id',
                'inventory_items.sku',
                'inventory_items.name',
                'inventory_items.price_cents',
                'stocks.quantity',
            ])
            ->map(fn ($r) => [
                'inventory_item_id' => (int) $r->inventory_item_id,
                'sku' => (string) $r->sku,
                'name' => (string) $r->name,
                'price_cents' => (int) $r->price_cents,
                'quantity' => (int) $r->quantity,
            ])
            ->all();

        return $rows;
    }
}

