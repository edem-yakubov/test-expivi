<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Port;

use Modules\Identity\Domain\Model\HashedPassword;

interface PasswordHasher
{
    public function hash(string $plainPassword): HashedPassword;

    public function verify(string $plainPassword, HashedPassword $hashedPassword): bool;
}
