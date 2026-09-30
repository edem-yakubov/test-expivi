<?php

declare(strict_types=1);

namespace Modules\Comment\Domain\Exception;

use Modules\Shared\Domain\Exception\NotFound;

/**
 * Same error code as the Identity module's ("user-not-found"), so clients see one problem type for a missing user.
 */
final class UserNotFound extends NotFound
{
    public static function create(): self
    {
        return new self('No user with this id exists.');
    }
}
