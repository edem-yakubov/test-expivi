<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Data;

use DateTimeImmutable;
use Modules\Identity\Domain\Model\User;
use Modules\Media\Application\Contract\ImageView;
use Spatie\LaravelData\Data;

/**
 * Public profile header, visible to every signed-in user: who they are and how much they posted, liked and
 * commented. No private fields. The lists themselves are separate, paginated endpoints.
 */
final class UserProfileView extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $username,
        public ?string $bio,
        public ?ImageView $avatar,
        public ProfileCounts $counts,
        public DateTimeImmutable $createdAt,
    ) {}

    public static function fromUser(User $user, ?ImageView $avatar, ProfileCounts $counts): self
    {
        return new self(
            $user->id->value,
            $user->name->value,
            $user->username->value,
            $user->bio?->value,
            $avatar,
            $counts,
            $user->registeredAt,
        );
    }
}
