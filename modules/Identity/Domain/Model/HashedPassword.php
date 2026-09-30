<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Model;

use InvalidArgumentException;

/**
 * A password hash. The domain never sees plain-text passwords after registration: hashing and verification sit
 * behind the application's PasswordHasher port.
 */
final readonly class HashedPassword
{
    public function __construct(public string $hash)
    {
        if ($hash === '') {
            throw new InvalidArgumentException('A password hash cannot be empty.');
        }
    }
}
