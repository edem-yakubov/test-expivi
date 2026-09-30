<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Exception;

use Modules\Shared\Domain\Exception\InvariantViolation;

final class EmailAlreadyTaken extends InvariantViolation
{
    public static function create(): self
    {
        return self::forField('email', 'This email address is already registered.');
    }
}
