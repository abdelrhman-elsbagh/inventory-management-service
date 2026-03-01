<?php

namespace App\Interfaces\Http\Responses;

use Illuminate\Http\JsonResponse;

class SuccessResponse
{
    public static function make(array $data = [], int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => $data,
        ], $status);
    }
}
