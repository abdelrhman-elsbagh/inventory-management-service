<?php

use App\Domain\Inventory\Entities\StockTransfer;
use App\Domain\Inventory\Exceptions\SameWarehouseTransferNotAllowed;
use App\Domain\Inventory\ValueObjects\IdempotencyKey;
use App\Domain\Inventory\ValueObjects\InventoryItemId;
use App\Domain\Inventory\ValueObjects\Quantity;
use App\Domain\Inventory\ValueObjects\WarehouseId;

it('throws when transferring to the same warehouse', function () {
    $warehouseId = new WarehouseId(1);
    $itemId = new InventoryItemId(1);
    $qty = new Quantity(5);

    $fn = fn () => new StockTransfer(
        fromWarehouseId: $warehouseId,
        toWarehouseId: $warehouseId,
        inventoryItemId: $itemId,
        quantity: $qty,
        idempotencyKey: null,
    );

    expect($fn)->toThrow(SameWarehouseTransferNotAllowed::class);
});
