<?php

use App\Domain\Inventory\Exceptions\DomainInvariantViolation;
use App\Interfaces\Http\Responses\ErrorResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: '',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (DomainInvariantViolation $e) {
            $errors = ['code' => class_basename($e::class)];
            if ($e instanceof \App\Domain\Inventory\Exceptions\InsufficientStock) {
                $errors['warehouse_id'] = $e->warehouseId->toInt();
                $errors['inventory_item_id'] = $e->inventoryItemId->toInt();
                $errors['available_quantity'] = $e->availableQuantity;
                $errors['requested_quantity'] = $e->requestedQuantity;
            } elseif ($e instanceof \App\Domain\Inventory\Exceptions\SameWarehouseTransferNotAllowed) {
                $errors['warehouse_id'] = $e->warehouseId->toInt();
            }

            return ErrorResponse::make($e->getMessage(), $errors, 422);
        });
    })->create();
