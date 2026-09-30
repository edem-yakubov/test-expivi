<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Persistence;

use Modules\Identity\Domain\Model\Bio;
use Modules\Identity\Domain\Model\DisplayName;
use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Model\HashedPassword;
use Modules\Identity\Domain\Model\User;
use Modules\Identity\Domain\Model\Username;
use Modules\Shared\Domain\Model\ImageId;
use Modules\Shared\Domain\Model\UserId;

final class UserMapper
{
    public static function toDomain(UserModel $model): User
    {
        return User::reconstitute(
            UserId::fromString($model->id),
            DisplayName::fromString($model->name),
            Username::fromString($model->username),
            Email::fromString($model->email),
            new HashedPassword($model->password),
            $model->bio === null ? null : Bio::fromString($model->bio),
            $model->created_at->toDateTimeImmutable(),
            $model->avatar_image_id === null ? null : ImageId::fromString($model->avatar_image_id),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function toAttributes(User $user): array
    {
        return [
            'id' => $user->id->value,
            'name' => $user->name->value,
            'username' => $user->username->value,
            'email' => $user->email->value,
            'password' => $user->password->hash,
            'bio' => $user->bio?->value,
            'avatar_image_id' => $user->avatar()?->value,
            'created_at' => $user->registeredAt,
        ];
    }
}
