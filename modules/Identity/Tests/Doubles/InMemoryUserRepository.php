<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Doubles;

use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Model\User;
use Modules\Identity\Domain\Model\Username;
use Modules\Identity\Domain\Repository\UserRepository;
use Modules\Shared\Domain\Model\UserId;

final class InMemoryUserRepository implements UserRepository
{
    /** @var array<string, User> */
    private array $users = [];

    public function save(User $user): void
    {
        $this->users[$user->id->value] = $user;
    }

    public function byId(UserId $id): ?User
    {
        return $this->users[$id->value] ?? null;
    }

    public function byEmail(Email $email): ?User
    {
        foreach ($this->users as $user) {
            if ($user->email->equals($email)) {
                return $user;
            }
        }

        return null;
    }

    public function emailIsTaken(Email $email): bool
    {
        return $this->byEmail($email) !== null;
    }

    public function usernameIsTaken(Username $username): bool
    {
        foreach ($this->users as $user) {
            if ($user->username->equals($username)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<User>
     */
    public function all(): array
    {
        return array_values($this->users);
    }
}
