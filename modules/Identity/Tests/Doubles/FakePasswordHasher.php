<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Doubles;

use Modules\Identity\Application\Port\PasswordHasher;
use Modules\Identity\Domain\Model\HashedPassword;

/**
 * Reversible "hashing" for unit tests, counting calls to prove the timing-equalising hash happens.
 */
final class FakePasswordHasher implements PasswordHasher
{
    public int $hashCalls = 0;

    public function hash(string $plainPassword): HashedPassword
    {
        $this->hashCalls++;

        return new HashedPassword('hashed:'.$plainPassword);
    }

    public function verify(string $plainPassword, HashedPassword $hashedPassword): bool
    {
        return $hashedPassword->hash === 'hashed:'.$plainPassword;
    }
}
