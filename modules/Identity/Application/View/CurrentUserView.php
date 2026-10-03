<?php

declare(strict_types=1);

namespace Modules\Identity\Application\View;

use DateTimeImmutable;
use Modules\Identity\Domain\Model\User;
use Modules\Media\Application\Contract\ImageView;
use Spatie\LaravelData\Data;

/**
 * The authenticated user's own account, including private fields such as the email address.
 */
final class CurrentUserView extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $username,
        public string $email,
        public ?string $bio,
        public ?ImageView $avatar,
        public DateTimeImmutable $createdAt,
    ) {}

    public static function fromUser(User $user, ?ImageView $avatar): self
    {
        return new self(
            $user->id->value,
            $user->name->value,
            $user->username->value,
            $user->email->value,
            $user->bio?->value,
            $avatar,
            $user->registeredAt,
        );
    }
}
