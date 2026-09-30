<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Exception;

use Modules\Shared\Domain\Exception\InvariantViolation;

final class InvalidDisplayName extends InvariantViolation
{
    public static function create(): self
    {
        return self::forField('name', 'The name must be 1 to 50 characters.');
    }
}
