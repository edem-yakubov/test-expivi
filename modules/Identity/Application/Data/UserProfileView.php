<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Data;

use DateTimeImmutable;
use Modules\Identity\Domain\Model\User;
use Spatie\LaravelData\Data;

/**
 * Public profile header, visible to every signed-in user. No private fields.
 */
final class UserProfileView extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $username,
        public ?string $bio,
        public DateTimeImmutable $createdAt,
    ) {}

    public static function fromUser(User $user): self
    {
        return new self(
            $user->id->value,
            $user->name->value,
            $user->username->value,
            $user->bio?->value,
            $user->registeredAt,
        );
    }
}
