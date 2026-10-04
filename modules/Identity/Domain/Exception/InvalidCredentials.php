<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Exception;

use Modules\Shared\Domain\Exception\AuthenticationFailed;

final class InvalidCredentials extends AuthenticationFailed
{
    public static function create(): self
    {
        return new self('These credentials do not match our records.');
    }
}
