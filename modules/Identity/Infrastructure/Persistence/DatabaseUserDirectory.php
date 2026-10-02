<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Persistence;

use Modules\Identity\Application\Contract\UserDirectory;
use Modules\Identity\Application\Contract\UserSummary;
use Modules\Shared\Domain\Model\UserId;

final readonly class DatabaseUserDirectory implements UserDirectory
{
    public function find(UserId $id): ?UserSummary
    {
        $user = UserModel::query()
            ->find($id->value, ['id', 'name', 'username', 'email']);

        if ($user === null) {
            return null;
        }

        return new UserSummary(UserId::fromString($user->id), $user->name, $user->username, $user->email);
    }
}
