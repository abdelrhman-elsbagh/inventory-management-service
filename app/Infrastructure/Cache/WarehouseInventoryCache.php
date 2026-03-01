<?php

namespace App\Infrastructure\Cache;

use Illuminate\Support\Facades\Cache;

class WarehouseInventoryCache
{
    public function remember(int $warehouseId, \Closure $resolver): array
    {
        return Cache::remember(
            $this->key($warehouseId),
            now()->addSeconds((int) config('inventory.cache_ttl_seconds')),
            $resolver,
        );
    }

    public function forget(int $warehouseId): void
    {
        Cache::forget($this->key($warehouseId));
    }

    public function key(int $warehouseId): string
    {
        return "warehouse:{$warehouseId}:inventory:v1";
    }
}

