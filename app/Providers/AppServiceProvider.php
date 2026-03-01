<?php

namespace App\Providers;

use App\Application\UseCases\Ports\StockRepository;
use App\Application\UseCases\Ports\StockTransferRepository;
use App\Application\UseCases\Ports\WarehouseInventoryReadRepository;
use App\Infrastructure\Repositories\EloquentStockRepository;
use App\Infrastructure\Repositories\EloquentStockTransferRepository;
use App\Infrastructure\Repositories\EloquentWarehouseInventoryReadRepository;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(StockRepository::class, EloquentStockRepository::class);
        $this->app->bind(StockTransferRepository::class, EloquentStockTransferRepository::class);
        $this->app->bind(WarehouseInventoryReadRepository::class, EloquentWarehouseInventoryReadRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
