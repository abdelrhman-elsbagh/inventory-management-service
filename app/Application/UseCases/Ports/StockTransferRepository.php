<?php

namespace App\Application\UseCases\Ports;

use App\Infrastructure\Persistence\Eloquent\Models\StockTransfer;

interface StockTransferRepository
{
    public function findByIdempotencyKey(string $idempotencyKey): ?StockTransfer;

    public function create(array $attributes): StockTransfer;
}

