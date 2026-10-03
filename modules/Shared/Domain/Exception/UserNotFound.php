<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Exception;

/**
 * In the shared kernel, next to UserId: every module that is handed a user id answers a missing user the same way.
 */
final class UserNotFound extends NotFound
{
    public static function create(): self
    {
        return new self('No user with this id exists.');
    }
}
