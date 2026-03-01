<?php

/**
 * Validates event dispatch and listener queue behavior.
 * Uses Queue::fake() to assert behavior only — no over-mocking of internal transfer logic.
 */
use App\Domain\Inventory\Events\LowStockDetected;
use App\Infrastructure\Logging\Listeners\LogLowStockDetected;
use App\Infrastructure\Persistence\Eloquent\Models\InventoryItem;
use App\Infrastructure\Persistence\Eloquent\Models\Stock;
use App\Infrastructure\Persistence\Eloquent\Models\Warehouse;
use App\Models\User;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;

it('dispatches LowStockDetected and queues its listener', function () {
    Queue::fake();
    $captured = null;
    Event::listen(LowStockDetected::class, function (LowStockDetected $event) use (&$captured) {
        $captured = $event;
    });

    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $from = Warehouse::factory()->create();
    $to = Warehouse::factory()->create();
    $item = InventoryItem::factory()->create();

    Stock::query()->create([
        'warehouse_id' => $from->id,
        'inventory_item_id' => $item->id,
        'quantity' => 6,
    ]);
    Stock::query()->create([
        'warehouse_id' => $to->id,
        'inventory_item_id' => $item->id,
        'quantity' => 0,
    ]);

    $this->postJson('/stock-transfers', [
        'from_warehouse_id' => $from->id,
        'to_warehouse_id' => $to->id,
        'inventory_item_id' => $item->id,
        'quantity' => 2,
        'idempotency_key' => 'k-low',
    ])->assertCreated();

    // Assert the event is dispatched
    expect($captured)->toBeInstanceOf(LowStockDetected::class);
    expect($captured->warehouseId->toInt())->toBe($from->id);
    expect($captured->inventoryItemId->toInt())->toBe($item->id);
    expect($captured->previousQuantity)->toBe(6);
    expect($captured->newQuantity)->toBe(4);

    // Assert the specific listener job is pushed
    Queue::assertPushed(CallQueuedListener::class, function (CallQueuedListener $job) {
        return $job->class === LogLowStockDetected::class;
    });
});

