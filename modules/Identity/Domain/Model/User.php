<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Model;

use DateTimeImmutable;
use Modules\Identity\Domain\Event\UserRegistered;
use Modules\Shared\Domain\Model\AggregateRoot;
use Modules\Shared\Domain\Model\UserId;

final class User extends AggregateRoot
{
    private function __construct(
        public readonly UserId $id,
        public readonly DisplayName $name,
        public readonly Username $username,
        public readonly Email $email,
        public readonly HashedPassword $password,
        public readonly ?Bio $bio,
        public readonly DateTimeImmutable $registeredAt,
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
        $user = new self($id, $name, $username, $email, $password, $bio, $now);
        $user->recordThat(new UserRegistered($id, $now));

        return $user;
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
    ): self {
        return new self($id, $name, $username, $email, $password, $bio, $registeredAt);
    }
}
