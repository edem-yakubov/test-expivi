<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Exception;

use Modules\Shared\Domain\Exception\InvariantViolation;

final class InvalidPicture extends InvariantViolation
{
    public static function missing(): self
    {
        return self::forField('image', 'A picture post needs an image.');
    }
}
