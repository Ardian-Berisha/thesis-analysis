<?php

declare(strict_types=1);

namespace Src\Modules\Auth\Http;

use Illuminate\Http\JsonResponse;
use Src\Modules\Auth\Application\AuthenticateUser;

final class AuthController
{
    public function login(LoginRequest $request, AuthenticateUser $auth): JsonResponse
    {
        $token = $auth->login(
            (string) $request->validated('email'),
            (string) $request->validated('password'),
        );

        return response()->json(['token' => $token]);
    }
}
