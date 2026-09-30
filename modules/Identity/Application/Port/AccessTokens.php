<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Port;

use Modules\Shared\Domain\Model\UserId;

/**
 * API access tokens (one per device), so a client can authenticate its requests.
 */
interface AccessTokens
{
    public function issue(UserId $userId, string $deviceName): IssuedToken;

    public function revoke(string $tokenId): void;
}
