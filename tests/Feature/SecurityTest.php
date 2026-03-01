<?php

use App\Infrastructure\Persistence\Eloquent\Models\InventoryItem;
use App\Infrastructure\Persistence\Eloquent\Models\Stock;
use App\Infrastructure\Persistence\Eloquent\Models\Warehouse;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('returns 401 when unauthenticated user attempts stock transfer', function () {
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

    $response = $this->postJson('/stock-transfers', [
        'from_warehouse_id' => $from->id,
        'to_warehouse_id' => $to->id,
        'inventory_item_id' => $item->id,
        'quantity' => 1,
    ]);

    $response->assertStatus(401);
});

it('returns 401 for invalid login credentials (authentication failure)', function () {
    User::factory()->create(['email' => 'admin@example.com']);

    $response = $this->postJson('/auth/token', [
        'email' => 'admin@example.com',
        'password' => 'wrong-password',
    ]);

    $response->assertStatus(401);
    $response->assertJsonStructure(['message']);
});

it('returns 422 for invalid login input format (validation error)', function () {
    $response = $this->postJson('/auth/token', [
        'email' => 'not-an-email',
        'password' => '',
    ]);

    $response->assertStatus(422);
    $response->assertJsonStructure(['message', 'errors']);
});

it('returns 401 when protected endpoint receives invalid token', function () {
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

    $response = $this->postJson('/stock-transfers', [
        'from_warehouse_id' => $from->id,
        'to_warehouse_id' => $to->id,
        'inventory_item_id' => $item->id,
        'quantity' => 1,
    ], [
        'Authorization' => 'Bearer invalid-token',
    ]);

    $response->assertStatus(401);
});
