<?php

namespace App\Interfaces\Http\Controllers;

use App\Application\UseCases\ListInventoryItemsUseCase;
use App\Interfaces\Http\Responses\PaginatedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryItemController
{
    public function __construct(private readonly ListInventoryItemsUseCase $useCase)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = array_filter([
            'q' => $request->string('q')->toString(),
            'min_price_cents' => $request->integer('min_price_cents') ?: null,
            'max_price_cents' => $request->integer('max_price_cents') ?: null,
        ], fn ($v) => $v !== null && $v !== '');

        $perPage = $request->integer('per_page') ?: 15;
        $paginator = $this->useCase->execute($filters, $perPage);

        return PaginatedResponse::fromPaginator($paginator);
    }
}

