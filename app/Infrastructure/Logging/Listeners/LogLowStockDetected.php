<?php

namespace App\Infrastructure\Logging\Listeners;

use App\Domain\Inventory\Events\LowStockDetected;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class LogLowStockDetected implements ShouldQueue
{
    use InteractsWithQueue;

    public function handle(LowStockDetected $event): void
    {
        Log::info('domain.low_stock_detected', [
            'warehouse_id' => $event->warehouseId->toInt(),
            'inventory_item_id' => $event->inventoryItemId->toInt(),
            'previous_quantity' => $event->previousQuantity,
            'new_quantity' => $event->newQuantity,
            'threshold' => $event->threshold,
        ]);
    }
}

