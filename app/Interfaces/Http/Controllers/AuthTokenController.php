<?php

namespace App\Interfaces\Http\Controllers;

use App\Interfaces\Http\Requests\AuthTokenRequest;
use App\Interfaces\Http\Responses\ErrorResponse;
use App\Interfaces\Http\Responses\SuccessResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class AuthTokenController
{
    public function __invoke(AuthTokenRequest $request): JsonResponse
    {
        /** @var array{email:string,password:string,device_name?:string} $data */
        $data = $request->validated();

        $user = User::query()->where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return ErrorResponse::make('Invalid credentials.', [], 401);
        }

        $deviceName = $data['device_name'] ?? 'api';
        $token = $user->createToken($deviceName)->plainTextToken;

        return SuccessResponse::make([
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }
}

