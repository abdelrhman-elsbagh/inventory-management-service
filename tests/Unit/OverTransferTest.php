<?php

use App\Domain\Inventory\Entities\Stock;
use App\Domain\Inventory\Exceptions\InsufficientStock;
use App\Domain\Inventory\ValueObjects\InventoryItemId;
use App\Domain\Inventory\ValueObjects\Quantity;
use App\Domain\Inventory\ValueObjects\WarehouseId;

it('throws when transferring more than available', function () {
    $stock = new Stock(
        warehouseId: new WarehouseId(1),
        inventoryItemId: new InventoryItemId(1),
        quantity: new Quantity(5),
    );

    $fn = fn () => $stock->decrease(new Quantity(6), 5);

    expect($fn)->toThrow(InsufficientStock::class);
});

