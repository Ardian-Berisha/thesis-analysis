<?php

declare(strict_types=1);

namespace Src\Modules\Auth\Http;

use Closure;
use Illuminate\Http\Request;
use Src\Modules\Auth\Domain\TokenIssuer;
use Src\Shared\ApiException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class VerifyJwt
{
    public function __construct(private readonly TokenIssuer $tokens)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $header = (string) $request->header('Authorization', '');
        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) !== 1) {
            throw new ApiException(401, 'Unauthorized');
        }

        try {
            $this->tokens->verify($matches[1]);
        } catch (Throwable) {
            throw new ApiException(401, 'Unauthorized');
        }

        return $next($request);
    }
}
