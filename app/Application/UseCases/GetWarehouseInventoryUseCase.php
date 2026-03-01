<?php

namespace App\Application\UseCases;

use App\Application\UseCases\Ports\WarehouseInventoryReadRepository;
use App\Infrastructure\Cache\WarehouseInventoryCache;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;

class GetWarehouseInventoryUseCase
{
    public function __construct(
        private readonly WarehouseInventoryReadRepository $readRepository,
        private readonly WarehouseInventoryCache $cache,
    ) {
    }

    public function execute(int $warehouseId, int $page = 1, int $perPage = 15): LengthAwarePaginator
    {
        $all = $this->cache->remember($warehouseId, function () use ($warehouseId) {
            return $this->readRepository->getWarehouseInventory($warehouseId);
        });

        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $total = count($all);
        $offset = ($page - 1) * $perPage;
        $items = array_slice($all, $offset, $perPage);

        return new Paginator($items, $total, $perPage, $page, ['path' => request()->url()]);
    }
}

