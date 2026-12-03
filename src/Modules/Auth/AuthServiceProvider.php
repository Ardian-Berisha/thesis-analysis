<?php

declare(strict_types=1);

namespace Src\Modules\Auth;

use Illuminate\Support\ServiceProvider;
use Src\Modules\Auth\Domain\TokenIssuer;
use Src\Modules\Auth\Domain\UserRepository;
use Src\Modules\Auth\Http\VerifyJwt;
use Src\Modules\Auth\Infrastructure\EloquentUserRepository;
use Src\Modules\Auth\Infrastructure\JwtTokenIssuer;

final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(UserRepository::class, EloquentUserRepository::class);
        $this->app->bind(TokenIssuer::class, JwtTokenIssuer::class);
    }

    public function boot(): void
    {
        $this->app->make('router')->aliasMiddleware('jwt', VerifyJwt::class);
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/migrations');
        $this->loadRoutesFrom(__DIR__.'/Http/routes.php');
    }
}
