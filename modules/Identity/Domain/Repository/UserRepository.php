<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Repository;

use Modules\Identity\Domain\Exception\EmailAlreadyTaken;
use Modules\Identity\Domain\Exception\UsernameAlreadyTaken;
use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Model\User;
use Modules\Identity\Domain\Model\Username;
use Modules\Shared\Domain\Model\UserId;

interface UserRepository
{
    /**
     * @throws EmailAlreadyTaken|UsernameAlreadyTaken when another user holds the email or username, including
     *                                                when a concurrent registration won the race
     */
    public function save(User $user): void;

    public function byId(UserId $id): ?User;

    public function byEmail(Email $email): ?User;

    public function emailIsTaken(Email $email): bool;

    /**
     * Case-insensitive: "Jane" is taken when "jane" exists.
     */
    public function usernameIsTaken(Username $username): bool;
}
