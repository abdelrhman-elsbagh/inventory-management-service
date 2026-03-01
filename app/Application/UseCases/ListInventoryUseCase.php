<?php

namespace App\Application\UseCases;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ListInventoryUseCase
{
    /**
     * @param array{
     *   warehouse_id?:int,
     *   inventory_item_id?:int,
     *   sku?:string,
     *   name?:string
     * } $filters
     */
    public function execute(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = DB::table('stocks')
            ->join('warehouses', 'warehouses.id', '=', 'stocks.warehouse_id')
            ->join('inventory_items', 'inventory_items.id', '=', 'stocks.inventory_item_id')
            ->orderBy('warehouses.id')
            ->orderBy('inventory_items.id')
            ->select([
                'warehouses.id as warehouse_id',
                'warehouses.name as warehouse_name',
                'warehouses.location as warehouse_location',
                'inventory_items.id as inventory_item_id',
                'inventory_items.sku',
                'inventory_items.name as inventory_item_name',
                'inventory_items.price_cents',
                'stocks.quantity',
            ]);

        if (isset($filters['warehouse_id'])) {
            $query->where('stocks.warehouse_id', (int) $filters['warehouse_id']);
        }
        if (isset($filters['inventory_item_id'])) {
            $query->where('stocks.inventory_item_id', (int) $filters['inventory_item_id']);
        }
        if (isset($filters['sku']) && $filters['sku'] !== '') {
            $query->where('inventory_items.sku', $filters['sku']);
        }
        if (isset($filters['name']) && $filters['name'] !== '') {
            $query->where('inventory_items.name', 'like', '%'.$filters['name'].'%');
        }

        $perPage = max(1, min(100, $perPage));

        return $query->paginate($perPage);
    }
}

