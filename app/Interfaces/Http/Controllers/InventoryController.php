<?php

namespace App\Interfaces\Http\Controllers;

use App\Application\UseCases\ListInventoryUseCase;
use App\Interfaces\Http\Responses\PaginatedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController
{
    public function __construct(private readonly ListInventoryUseCase $useCase)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $filters = array_filter([
            'warehouse_id' => $request->integer('warehouse_id') ?: null,
            'inventory_item_id' => $request->integer('inventory_item_id') ?: null,
            'sku' => $request->string('sku')->toString(),
            'name' => $request->string('name')->toString(),
        ], fn ($v) => $v !== null && $v !== '');

        $perPage = $request->integer('per_page') ?: 15;
        $paginator = $this->useCase->execute($filters, $perPage);

        return PaginatedResponse::fromPaginator($paginator);
    }
}

