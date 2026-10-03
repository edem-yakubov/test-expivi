<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Exception;

/**
 * In the shared kernel, next to PostId: every module that is handed a post id answers a missing post the same way.
 */
final class PostNotFound extends NotFound
{
    public static function create(): self
    {
        return new self('No post with this id exists.');
    }
}
