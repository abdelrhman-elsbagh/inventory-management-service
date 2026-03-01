<?php

namespace Database\Seeders;

use App\Infrastructure\Persistence\Eloquent\Models\InventoryItem;
use App\Infrastructure\Persistence\Eloquent\Models\Stock;
use App\Infrastructure\Persistence\Eloquent\Models\Warehouse;
use Illuminate\Database\Seeder;

class DemoInventorySeeder extends Seeder
{
    public function run(): void
    {
        $w1 = Warehouse::query()->firstOrCreate(
            ['name' => 'Main Warehouse'],
            ['location' => 'Cairo'],
        );

        $w2 = Warehouse::query()->firstOrCreate(
            ['name' => 'Secondary Warehouse'],
            ['location' => 'Alexandria'],
        );

        // Only create items if none exist (idempotent for container restarts)
        $items = InventoryItem::query()->count() > 0
            ? InventoryItem::query()->get()
            : InventoryItem::factory()->count(10)->create();

        foreach ($items as $item) {
            Stock::query()->updateOrCreate(
                ['warehouse_id' => $w1->id, 'inventory_item_id' => $item->id],
                ['quantity' => random_int(5, 30)],
            );

            Stock::query()->updateOrCreate(
                ['warehouse_id' => $w2->id, 'inventory_item_id' => $item->id],
                ['quantity' => random_int(0, 15)],
            );
        }
    }
}

