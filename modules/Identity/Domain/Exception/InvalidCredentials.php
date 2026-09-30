<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Exception;

use Modules\Shared\Domain\Exception\InvariantViolation;

final class InvalidCredentials extends InvariantViolation
{
    public static function create(): self
    {
        return self::forField('email', 'These credentials do not match our records.');
    }
}
