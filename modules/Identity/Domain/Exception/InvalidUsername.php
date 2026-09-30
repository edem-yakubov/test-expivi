<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Exception;

use Modules\Shared\Domain\Exception\InvariantViolation;

final class InvalidUsername extends InvariantViolation
{
    public static function create(): self
    {
        return self::forField('username', 'The username must be 3 to 30 characters: letters, digits and underscores.');
    }
}
