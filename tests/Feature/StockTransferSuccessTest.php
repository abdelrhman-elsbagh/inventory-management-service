<?php

use App\Infrastructure\Persistence\Eloquent\Models\InventoryItem;
use App\Infrastructure\Persistence\Eloquent\Models\Stock;
use App\Infrastructure\Persistence\Eloquent\Models\Warehouse;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('transfers stock between warehouses successfully', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $from = Warehouse::factory()->create();
    $to = Warehouse::factory()->create();
    $item = InventoryItem::factory()->create();

    Stock::query()->create([
        'warehouse_id' => $from->id,
        'inventory_item_id' => $item->id,
        'quantity' => 10,
    ]);
    Stock::query()->create([
        'warehouse_id' => $to->id,
        'inventory_item_id' => $item->id,
        'quantity' => 1,
    ]);

    $resp = $this->postJson('/stock-transfers', [
        'from_warehouse_id' => $from->id,
        'to_warehouse_id' => $to->id,
        'inventory_item_id' => $item->id,
        'quantity' => 7,
        'idempotency_key' => 'k-1',
    ]);

    $resp->assertCreated();

    expect(Stock::query()
        ->where('warehouse_id', $from->id)
        ->where('inventory_item_id', $item->id)
        ->value('quantity'))->toBe(3);

    expect(Stock::query()
        ->where('warehouse_id', $to->id)
        ->where('inventory_item_id', $item->id)
        ->value('quantity'))->toBe(8);
});

