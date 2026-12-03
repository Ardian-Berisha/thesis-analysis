<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;

final class AuthController extends Controller
{
    public function login(LoginRequest $request, AuthService $auth): JsonResponse
    {
        $token = $auth->login(
            (string) $request->validated('email'),
            (string) $request->validated('password'),
        );

        return response()->json(['token' => $token]);
    }
}
