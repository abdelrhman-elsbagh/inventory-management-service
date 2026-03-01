<?php

namespace App\Infrastructure\Repositories;

use App\Application\UseCases\Ports\StockTransferRepository;
use App\Infrastructure\Persistence\Eloquent\Models\StockTransfer;

class EloquentStockTransferRepository implements StockTransferRepository
{
    public function findByIdempotencyKey(string $idempotencyKey): ?StockTransfer
    {
        return StockTransfer::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();
    }

    public function create(array $attributes): StockTransfer
    {
        return StockTransfer::query()->create($attributes);
    }
}

