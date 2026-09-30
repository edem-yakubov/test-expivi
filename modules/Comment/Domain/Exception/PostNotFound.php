<?php

declare(strict_types=1);

namespace Modules\Comment\Domain\Exception;

use Modules\Shared\Domain\Exception\NotFound;

/**
 * Same error code as the Post module's ("post-not-found"), so clients see one problem type for a missing post.
 */
final class PostNotFound extends NotFound
{
    public static function create(): self
    {
        return new self('No post with this id exists.');
    }
}
