<?php

use App\Infrastructure\Persistence\Eloquent\Models\InventoryItem;
use App\Infrastructure\Persistence\Eloquent\Models\Stock;
use App\Infrastructure\Persistence\Eloquent\Models\StockTransfer;
use App\Infrastructure\Persistence\Eloquent\Models\Warehouse;
use Symfony\Component\Process\Process;

it('prevents race conditions with pessimistic locking', function () {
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

    $script = base_path('tests/Support/run_transfer.php');

    $p1 = new Process(
        ['php', $script, (string) $from->id, (string) $to->id, (string) $item->id, '7', 'k-c1'],
        base_path(),
        array_merge($_ENV, ['INVENTORY_TRANSFER_TEST_DELAY_US' => '800000']),
    );
    $p2 = new Process(
        ['php', $script, (string) $from->id, (string) $to->id, (string) $item->id, '7', 'k-c2'],
        base_path(),
        array_merge($_ENV, ['INVENTORY_TRANSFER_TEST_DELAY_US' => '0']),
    );

    $p1->start();
    usleep(150000);
    $p2->start();

    $p1->wait();
    $p2->wait();

    $okCount = (int) $p1->isSuccessful() + (int) $p2->isSuccessful();
    expect($okCount)->toBe(1);

    expect(Stock::query()
        ->where('warehouse_id', $from->id)
        ->where('inventory_item_id', $item->id)
        ->value('quantity'))->toBe(3);

    expect(Stock::query()
        ->where('warehouse_id', $to->id)
        ->where('inventory_item_id', $item->id)
        ->value('quantity'))->toBe(7);

    expect(StockTransfer::query()->count())->toBe(1);
});

