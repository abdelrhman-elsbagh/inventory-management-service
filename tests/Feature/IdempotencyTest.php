<?php

use App\Infrastructure\Persistence\Eloquent\Models\InventoryItem;
use App\Infrastructure\Persistence\Eloquent\Models\Stock;
use App\Infrastructure\Persistence\Eloquent\Models\StockTransfer;
use App\Infrastructure\Persistence\Eloquent\Models\Warehouse;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('does not create duplicate transfers for same idempotency_key', function () {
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
        'quantity' => 0,
    ]);

    $payload = [
        'from_warehouse_id' => $from->id,
        'to_warehouse_id' => $to->id,
        'inventory_item_id' => $item->id,
        'quantity' => 4,
        'idempotency_key' => 'same-key',
    ];

    $this->postJson('/stock-transfers', $payload)->assertCreated();
    $this->postJson('/stock-transfers', $payload)->assertCreated();

    expect(StockTransfer::query()->where('idempotency_key', 'same-key')->count())->toBe(1);

    expect(Stock::query()
        ->where('warehouse_id', $from->id)
        ->where('inventory_item_id', $item->id)
        ->value('quantity'))->toBe(6);

    expect(Stock::query()
        ->where('warehouse_id', $to->id)
        ->where('inventory_item_id', $item->id)
        ->value('quantity'))->toBe(4);
});

