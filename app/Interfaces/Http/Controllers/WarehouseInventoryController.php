<?php

namespace App\Interfaces\Http\Controllers;

use App\Application\UseCases\GetWarehouseInventoryUseCase;
use App\Interfaces\Http\Responses\PaginatedResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WarehouseInventoryController
{
    public function __construct(private readonly GetWarehouseInventoryUseCase $useCase)
    {
    }

    public function __invoke(Request $request, int $warehouseId): JsonResponse
    {
        $page = $request->integer('page') ?: 1;
        $perPage = $request->integer('per_page') ?: 15;
        $paginator = $this->useCase->execute($warehouseId, $page, $perPage);

        return PaginatedResponse::fromPaginator($paginator);
    }
}

