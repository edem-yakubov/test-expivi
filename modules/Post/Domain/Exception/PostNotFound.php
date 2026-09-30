<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Exception;

use Modules\Shared\Domain\Exception\NotFound;

final class PostNotFound extends NotFound
{
    public static function create(): self
    {
        return new self('No post with this id exists.');
    }
}
