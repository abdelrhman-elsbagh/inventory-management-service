<?php

namespace App\Application\UseCases;

use App\Infrastructure\Persistence\Eloquent\Models\InventoryItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListInventoryItemsUseCase
{
    /**
     * @param array{
     *   q?:string,
     *   min_price_cents?:int,
     *   max_price_cents?:int
     * } $filters
     */
    public function execute(array $filters, int $perPage = 15): LengthAwarePaginator
    {
        $query = InventoryItem::query()->orderBy('id');

        if (isset($filters['q']) && $filters['q'] !== '') {
            $query->where('name', 'like', '%'.$filters['q'].'%');
        }
        if (isset($filters['min_price_cents'])) {
            $query->where('price_cents', '>=', (int) $filters['min_price_cents']);
        }
        if (isset($filters['max_price_cents'])) {
            $query->where('price_cents', '<=', (int) $filters['max_price_cents']);
        }

        $perPage = max(1, min(100, $perPage));

        return $query->paginate($perPage);
    }
}

