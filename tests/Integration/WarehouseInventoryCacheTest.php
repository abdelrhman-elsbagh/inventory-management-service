<?php

use App\Infrastructure\Persistence\Eloquent\Models\InventoryItem;
use App\Infrastructure\Persistence\Eloquent\Models\Stock;
use App\Infrastructure\Persistence\Eloquent\Models\Warehouse;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;

it('returns cached warehouse inventory and invalidates after transfer', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $initialQuantity = 10;
    $transferQuantity = 4;
    $expectedQuantityAfterTransfer = $initialQuantity - $transferQuantity;

    $warehouse = Warehouse::factory()->create(['name' => 'Cache Test Warehouse']);
    $item = InventoryItem::factory()->create(['name' => 'Cached Item']);
    Stock::query()->create([
        'warehouse_id' => $warehouse->id,
        'inventory_item_id' => $item->id,
        'quantity' => $initialQuantity,
    ]);

    $toWarehouse = Warehouse::factory()->create();
    Stock::query()->create([
        'warehouse_id' => $toWarehouse->id,
        'inventory_item_id' => $item->id,
        'quantity' => 0,
    ]);

    $cacheKey = "warehouse:{$warehouse->id}:inventory:v1";

    // Explicitly assert initial quantity
    $firstGet = $this->getJson("/warehouses/{$warehouse->id}/inventory");
    $firstGet->assertOk();
    $firstData = $firstGet->json('data');
    expect($firstData)->not->toBeEmpty();
    $initialCachedQty = collect($firstData)->firstWhere('inventory_item_id', $item->id)['quantity'];
    expect($initialCachedQty)->toBe($initialQuantity);

    expect(Cache::has($cacheKey))->toBeTrue();

    // Perform transfer
    $this->postJson('/stock-transfers', [
        'from_warehouse_id' => $warehouse->id,
        'to_warehouse_id' => $toWarehouse->id,
        'inventory_item_id' => $item->id,
        'quantity' => $transferQuantity,
        'idempotency_key' => 'cache-invalidation-test',
    ])->assertCreated();

    expect(Cache::has($cacheKey))->toBeFalse();

    // Assert updated quantity value (behavioral change, not just endpoint success)
    $secondGet = $this->getJson("/warehouses/{$warehouse->id}/inventory");
    $secondGet->assertOk();
    $secondData = $secondGet->json('data');
    $updatedCachedQty = collect($secondData)->firstWhere('inventory_item_id', $item->id)['quantity'];
    expect($updatedCachedQty)->toBe($expectedQuantityAfterTransfer);
});
