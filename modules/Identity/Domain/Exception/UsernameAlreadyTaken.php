<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Exception;

use Modules\Shared\Domain\Exception\InvariantViolation;

final class UsernameAlreadyTaken extends InvariantViolation
{
    public static function create(): self
    {
        return self::forField('username', 'This username is already taken.');
    }
}
