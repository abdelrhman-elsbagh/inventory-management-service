<?php

namespace App\Application\UseCases\Ports;

interface WarehouseInventoryReadRepository
{
    /**
     * @return array<int, array{
     *   inventory_item_id:int,
     *   sku:string,
     *   name:string,
     *   price_cents:int,
     *   quantity:int
     * }>
     */
    public function getWarehouseInventory(int $warehouseId): array;
}

