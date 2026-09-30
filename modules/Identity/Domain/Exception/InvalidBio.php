<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Exception;

use Modules\Shared\Domain\Exception\InvariantViolation;

final class InvalidBio extends InvariantViolation
{
    public static function create(): self
    {
        return self::forField('bio', 'The bio may not be longer than 160 characters.');
    }
}
