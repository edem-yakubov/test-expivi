<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Persistence\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Shared\Domain\Model\UserId;

/**
 * @extends Factory<UserModel>
 */
final class UserModelFactory extends Factory
{
    protected $model = UserModel::class;

    private static ?string $passwordHash = null;

    public function definition(): array
    {
        return [
            'id' => UserId::generate()->value,
            'name' => fake()
                ->name(),
            'username' => fake()
                ->unique()
                ->regexify('[a-z][a-z0-9_]{5,14}'),
            'email' => fake()
                ->unique()
                ->safeEmail(),
            'password' => self::$passwordHash ??= Hash::make('password'),
            'bio' => fake()
                ->optional()
                ->text(160),
        ];
    }
}
