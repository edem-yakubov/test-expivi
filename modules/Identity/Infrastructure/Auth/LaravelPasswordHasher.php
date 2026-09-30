<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Auth;

use Illuminate\Contracts\Hashing\Hasher;
use Modules\Identity\Application\Port\PasswordHasher;
use Modules\Identity\Domain\Model\HashedPassword;

final readonly class LaravelPasswordHasher implements PasswordHasher
{
    public function __construct(private Hasher $hasher) {}

    public function hash(string $plainPassword): HashedPassword
    {
        return new HashedPassword($this->hasher->make($plainPassword));
    }

    public function verify(string $plainPassword, HashedPassword $hashedPassword): bool
    {
        return $this->hasher->check($plainPassword, $hashedPassword->hash);
    }
}
