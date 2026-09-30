<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Exception;

use Modules\Shared\Domain\Exception\InvariantViolation;

final class InvalidEmail extends InvariantViolation
{
    public static function create(): self
    {
        return self::forField('email', 'The email must be a valid email address of at most 254 characters.');
    }
}
