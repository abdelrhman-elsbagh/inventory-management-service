<?php

use App\Infrastructure\Persistence\Eloquent\Models\InventoryItem;
use App\Infrastructure\Persistence\Eloquent\Models\Stock;
use App\Infrastructure\Persistence\Eloquent\Models\StockTransfer;
use App\Infrastructure\Persistence\Eloquent\Models\Warehouse;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->user = User::factory()->create();
    Sanctum::actingAs($this->user);

    $this->from = Warehouse::factory()->create();
    $this->to = Warehouse::factory()->create();
    $this->item = InventoryItem::factory()->create();

    Stock::query()->create([
        'warehouse_id' => $this->from->id,
        'inventory_item_id' => $this->item->id,
        'quantity' => 10,
    ]);
    Stock::query()->create([
        'warehouse_id' => $this->to->id,
        'inventory_item_id' => $this->item->id,
        'quantity' => 0,
    ]);
});

it('returns 422 when quantity is zero', function () {
    $response = $this->postJson('/stock-transfers', [
        'from_warehouse_id' => $this->from->id,
        'to_warehouse_id' => $this->to->id,
        'inventory_item_id' => $this->item->id,
        'quantity' => 0,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonStructure(['message', 'errors']);
});

it('returns 422 for same warehouse transfer', function () {
    $response = $this->postJson('/stock-transfers', [
        'from_warehouse_id' => $this->from->id,
        'to_warehouse_id' => $this->from->id,
        'inventory_item_id' => $this->item->id,
        'quantity' => 1,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonStructure(['message', 'errors']);
});

it('returns 422 when from_warehouse_id does not exist', function () {
    $response = $this->postJson('/stock-transfers', [
        'from_warehouse_id' => 99999,
        'to_warehouse_id' => $this->to->id,
        'inventory_item_id' => $this->item->id,
        'quantity' => 1,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonStructure(['message', 'errors']);
});

it('returns 422 when to_warehouse_id does not exist', function () {
    $response = $this->postJson('/stock-transfers', [
        'from_warehouse_id' => $this->from->id,
        'to_warehouse_id' => 99999,
        'inventory_item_id' => $this->item->id,
        'quantity' => 1,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonStructure(['message', 'errors']);
});

it('returns 422 when inventory_item_id does not exist', function () {
    $response = $this->postJson('/stock-transfers', [
        'from_warehouse_id' => $this->from->id,
        'to_warehouse_id' => $this->to->id,
        'inventory_item_id' => 99999,
        'quantity' => 1,
    ]);

    $response->assertUnprocessable();
    $response->assertJsonStructure(['message', 'errors']);
});

it('returns original transfer when duplicate idempotency_key has different payload', function () {
    $idempotencyKey = 'duplicate-key-diff-payload';
    $initialTransferCount = StockTransfer::query()->count();

    $firstPayload = [
        'from_warehouse_id' => $this->from->id,
        'to_warehouse_id' => $this->to->id,
        'inventory_item_id' => $this->item->id,
        'quantity' => 3,
        'idempotency_key' => $idempotencyKey,
    ];

    $firstResponse = $this->postJson('/stock-transfers', $firstPayload);
    $firstResponse->assertCreated();
    $originalData = $firstResponse->json('data');

    $secondPayload = [
        'from_warehouse_id' => $this->from->id,
        'to_warehouse_id' => $this->to->id,
        'inventory_item_id' => $this->item->id,
        'quantity' => 99,
        'idempotency_key' => $idempotencyKey,
    ];

    $secondResponse = $this->postJson('/stock-transfers', $secondPayload);
    $secondResponse->assertCreated();

    // Only one transfer exists in database
    expect(StockTransfer::query()->where('idempotency_key', $idempotencyKey)->count())->toBe(1);

    // Returned response matches the original transfer (not the different payload)
    expect($secondResponse->json('data.id'))->toBe($originalData['id']);
    expect($secondResponse->json('data.quantity'))->toBe($originalData['quantity']);
    expect($secondResponse->json('data.from_warehouse_id'))->toBe($originalData['from_warehouse_id']);
    expect($secondResponse->json('data.to_warehouse_id'))->toBe($originalData['to_warehouse_id']);
    expect($secondResponse->json('data.inventory_item_id'))->toBe($originalData['inventory_item_id']);

    // No new row is created
    expect(StockTransfer::query()->count())->toBe($initialTransferCount + 1);

    // Stock reflects original transfer quantity (3), not the duplicate payload (99)
    expect(Stock::query()
        ->where('warehouse_id', $this->from->id)
        ->where('inventory_item_id', $this->item->id)
        ->value('quantity'))->toBe(7);
});
