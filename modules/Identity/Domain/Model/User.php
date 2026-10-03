<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Model;

use DateTimeImmutable;
use Modules\Shared\Domain\Model\ImageId;
use Modules\Shared\Domain\Model\UserId;

/**
 * The user aggregate. It records no domain events: nothing reacts to a registration or an avatar change.
 */
final class User
{
    private function __construct(
        public readonly UserId $id,
        public readonly DisplayName $name,
        public readonly Username $username,
        public readonly Email $email,
        public readonly HashedPassword $password,
        public readonly ?Bio $bio,
        public readonly DateTimeImmutable $registeredAt,
        private ?ImageId $avatar = null,
    ) {}

    public static function register(
        UserId $id,
        DisplayName $name,
        Username $username,
        Email $email,
        HashedPassword $password,
        ?Bio $bio,
        DateTimeImmutable $now,
    ): self {
        return new self($id, $name, $username, $email, $password, $bio, $now);
    }

    /**
     * Rebuilds a user from storage. Records no events: nothing happened, the user already existed.
     */
    public static function reconstitute(
        UserId $id,
        DisplayName $name,
        Username $username,
        Email $email,
        HashedPassword $password,
        ?Bio $bio,
        DateTimeImmutable $registeredAt,
        ?ImageId $avatar = null,
    ): self {
        return new self($id, $name, $username, $email, $password, $bio, $registeredAt, $avatar);
    }

    public function avatar(): ?ImageId
    {
        return $this->avatar;
    }

    /**
     * @return ImageId|null the avatar it replaces, which the caller should have removed
     */
    public function changeAvatar(ImageId $image): ?ImageId
    {
        $previous = $this->avatar;
        $this->avatar = $image;

        return $previous;
    }

    /**
     * @return ImageId|null the avatar it removes, which the caller should have removed from storage
     */
    public function removeAvatar(): ?ImageId
    {
        $previous = $this->avatar;
        $this->avatar = null;

        return $previous;
    }
}
