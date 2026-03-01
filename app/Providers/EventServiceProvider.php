<?php

namespace App\Providers;

use App\Domain\Inventory\Events\LowStockDetected;
use App\Infrastructure\Logging\Listeners\LogLowStockDetected;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        LowStockDetected::class => [
            LogLowStockDetected::class,
        ],
    ];
}

