<?php

use App\Interfaces\Http\Controllers\AuthTokenController;
use App\Interfaces\Http\Controllers\InventoryController;
use App\Interfaces\Http\Controllers\InventoryItemController;
use App\Interfaces\Http\Controllers\StockTransferController;
use App\Interfaces\Http\Controllers\WarehouseInventoryController;
use Illuminate\Support\Facades\Route;

Route::post('/auth/token', AuthTokenController::class);

Route::get('/inventory', [InventoryController::class, 'index']);
Route::get('/inventory-items', [InventoryItemController::class, 'index']);

Route::get('/warehouses/{warehouseId}/inventory', WarehouseInventoryController::class);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/stock-transfers', StockTransferController::class);
});

