<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyJwt;
use App\Support\ApiException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            $internal = base_path('routes/internal.php');
            if (is_file($internal)) {
                Route::middleware('api')->group($internal);
            }
        },
    )
    ->withCommands()
    ->withMiddleware(function (Middleware $middleware): void {
        if (class_exists(VerifyJwt::class)) {
            $middleware->alias([
                'jwt' => VerifyJwt::class,
            ]);
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('internal/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ApiException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        });
    })->create();
