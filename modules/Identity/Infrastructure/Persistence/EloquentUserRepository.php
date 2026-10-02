<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Persistence;

use Illuminate\Database\UniqueConstraintViolationException;
use Modules\Identity\Domain\Exception\EmailAlreadyTaken;
use Modules\Identity\Domain\Exception\UsernameAlreadyTaken;
use Modules\Identity\Domain\Model\Email;
use Modules\Identity\Domain\Model\User;
use Modules\Identity\Domain\Model\Username;
use Modules\Identity\Domain\Repository\UserRepository;
use Modules\Shared\Domain\Model\UserId;

final readonly class EloquentUserRepository implements UserRepository
{
    public const EMAIL_UNIQUE_INDEX = 'users_email_unique';

    public const USERNAME_UNIQUE_INDEX = 'users_username_lower_unique';

    public function save(User $user): void
    {
        $model = UserModel::query()
            ->find($user->id->value) ?? new UserModel;
        $model->forceFill(UserMapper::toAttributes($user));

        try {
            $model->save();
        } catch (UniqueConstraintViolationException $exception) {
            // The unique indexes are the final guard when two registrations race past the handler's checks
            throw match (true) {
                str_contains($exception->getMessage(), self::EMAIL_UNIQUE_INDEX) => EmailAlreadyTaken::create(),
                str_contains($exception->getMessage(), self::USERNAME_UNIQUE_INDEX) => UsernameAlreadyTaken::create(),
                default => $exception,
            };
        }
    }

    public function byId(UserId $id): ?User
    {
        $model = UserModel::query()
            ->find($id->value);

        return $model === null ? null : UserMapper::toDomain($model);
    }

    public function byEmail(Email $email): ?User
    {
        $model = UserModel::query()
            ->where('email', $email->value)
            ->first();

        return $model === null ? null : UserMapper::toDomain($model);
    }

    public function emailIsTaken(Email $email): bool
    {
        return UserModel::query()
            ->where('email', $email->value)
            ->exists();
    }

    public function usernameIsTaken(Username $username): bool
    {
        return UserModel::query()
            ->whereRaw('lower(username) = ?', [strtolower($username->value)])
            ->exists();
    }
}
