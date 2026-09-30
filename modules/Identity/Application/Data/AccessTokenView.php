<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Data;

use DateTimeImmutable;
use Modules\Identity\Application\Port\IssuedToken;
use Modules\Identity\Domain\Model\User;
use Spatie\LaravelData\Data;

/**
 * Answer to register and login: the account plus a Bearer token for the Authorization header.
 */
final class AccessTokenView extends Data
{
    public function __construct(
        public CurrentUserView $user,
        public string $token,
        public string $tokenType,
        public ?DateTimeImmutable $expiresAt,
    ) {}

    public static function for(User $user, IssuedToken $token): self
    {
        return new self(CurrentUserView::fromUser($user), $token->plainTextToken, 'Bearer', $token->expiresAt);
    }
}
