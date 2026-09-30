<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Command;

use Modules\Identity\Application\Port\AccessTokens;

final readonly class LogOutHandler
{
    public function __construct(private AccessTokens $tokens) {}

    /**
     * Revokes the token the client used for this request. Tokens on the user's other devices stay valid.
     */
    public function handle(string $tokenId): void
    {
        $this->tokens->revoke($tokenId);
    }
}
