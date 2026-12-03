<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\JwtVerifier;
use App\Support\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class VerifyJwt
{
    public function __construct(private readonly JwtVerifier $tokens)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Authorization', '');
        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) !== 1) {
            throw new ApiException(401, 'Unauthorized');
        }

        try {
            $this->tokens->assertValid($matches[1]);
        } catch (Throwable) {
            throw new ApiException(401, 'Unauthorized');
        }

        return $next($request);
    }
}
