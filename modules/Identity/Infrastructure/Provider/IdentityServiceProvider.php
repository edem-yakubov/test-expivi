<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Provider;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Application\Contract\UserDirectory;
use Modules\Identity\Application\Port\AccessTokens;
use Modules\Identity\Application\Port\PasswordHasher;
use Modules\Identity\Application\Port\UserStatistics;
use Modules\Identity\Domain\Repository\UserRepository;
use Modules\Identity\Infrastructure\Auth\LaravelPasswordHasher;
use Modules\Identity\Infrastructure\Auth\PersonalAccessToken;
use Modules\Identity\Infrastructure\Auth\SanctumAccessTokens;
use Modules\Identity\Infrastructure\Persistence\DatabaseUserDirectory;
use Modules\Identity\Infrastructure\Persistence\DatabaseUserStatistics;
use Modules\Identity\Infrastructure\Persistence\EloquentUserRepository;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Shared\Infrastructure\Provider\ModuleServiceProvider;

final class IdentityServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        UserRepository::class => EloquentUserRepository::class,
        PasswordHasher::class => LaravelPasswordHasher::class,
        AccessTokens::class => SanctumAccessTokens::class,
        UserDirectory::class => DatabaseUserDirectory::class,
        UserStatistics::class => DatabaseUserStatistics::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);

        Relation::morphMap(['user' => UserModel::class]);

        // Brute-force protection: 5 login attempts per minute per email and IP, 10 registrations per minute per IP
        RateLimiter::for('login', fn (Request $request): Limit => Limit::perMinute(5)
            ->by(strtolower((string) $request->input('email')).'|'.$request->ip()));
        RateLimiter::for('register', fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->ip()));
    }
}
