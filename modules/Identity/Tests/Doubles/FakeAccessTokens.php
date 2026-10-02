<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Doubles;

use DateTimeImmutable;
use Modules\Identity\Application\Port\AccessTokens;
use Modules\Identity\Application\Port\IssuedToken;
use Modules\Shared\Domain\Model\UserId;

final class FakeAccessTokens implements AccessTokens
{
    /** @var list<string> */
    public array $revoked = [];

    public function issue(UserId $userId, string $deviceName): IssuedToken
    {
        return new IssuedToken(
            "token-for-{$userId->value}-on-{$deviceName}",
            new DateTimeImmutable('2026-10-30 12:00:00'),
        );
    }

    public function revoke(string $tokenId): void
    {
        $this->revoked[] = $tokenId;
    }
}
