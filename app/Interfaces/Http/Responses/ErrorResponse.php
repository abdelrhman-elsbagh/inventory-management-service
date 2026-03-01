<?php

namespace App\Interfaces\Http\Responses;

use Illuminate\Http\JsonResponse;

class ErrorResponse
{
    public static function make(
        string $message,
        array $errors = [],
        int $status = 400
    ): JsonResponse {
        return response()->json([
            'message' => $message,
            'errors'  => $errors,
        ], $status);
    }
}
