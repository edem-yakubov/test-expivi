<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Modules\Identity\Infrastructure\Persistence\Factories\UserModelFactory;

/**
 * Persistence model of a user and Laravel's authenticatable for Sanctum. Not a domain object: the rules live in
 * Modules\Identity\Domain\Model\User, and EloquentUserRepository maps between the two.
 *
 * @property string $id
 * @property string $name
 * @property string $username
 * @property string $email
 * @property string $password
 * @property string|null $bio
 * @property string|null $avatar_image_id
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table(name: 'users', keyType: 'string', incrementing: false)]
#[Hidden(['password'])]
#[UseFactory(UserModelFactory::class)]
final class UserModel extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserModelFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
