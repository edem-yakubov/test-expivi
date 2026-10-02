<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Auth;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;
use Modules\Identity\Application\Port\AccessTokens;
use Modules\Identity\Application\Port\IssuedToken;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Domain\Model\UserId;

final readonly class SanctumAccessTokens implements AccessTokens
{
    public function __construct(
        private Repository $config,
        private Clock $clock,
    ) {}

    public function issue(UserId $userId, string $deviceName): IssuedToken
    {
        $lifetimeInMinutes = $this->config->get('sanctum.expiration');
        $expiresAt = is_int($lifetimeInMinutes) && $lifetimeInMinutes > 0
            ? CarbonImmutable::instance($this->clock->now())
                ->addMinutes($lifetimeInMinutes)
            : null;

        $token = UserModel::query()
            ->findOrFail($userId->value)
            ->createToken($deviceName, ['*'], $expiresAt);

        return new IssuedToken($token->plainTextToken, $expiresAt?->toDateTimeImmutable());
    }

    public function revoke(string $tokenId): void
    {
        PersonalAccessToken::query()
            ->whereKey($tokenId)
            ->delete();
    }
}
