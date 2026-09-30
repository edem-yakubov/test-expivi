<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Doubles;

use Modules\Identity\Application\Contract\UserDirectory;
use Modules\Identity\Application\Contract\UserSummary;
use Modules\Shared\Domain\Model\UserId;

final class FakeUserDirectory implements UserDirectory
{
    /** @var array<string, UserSummary> */
    private array $users = [];

    public function add(string $name, string $username): UserSummary
    {
        $user = new UserSummary(UserId::generate(), $name, $username, "{$username}@example.com");

        return $this->users[$user->id->value] = $user;
    }

    public function find(UserId $id): ?UserSummary
    {
        return $this->users[$id->value] ?? null;
    }
}
