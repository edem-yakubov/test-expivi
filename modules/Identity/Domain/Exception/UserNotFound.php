<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Exception;

use Modules\Shared\Domain\Exception\NotFound;

final class UserNotFound extends NotFound
{
    public static function create(): self
    {
        return new self('No user with this id exists.');
    }
}
