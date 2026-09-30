<?php

declare(strict_types=1);

namespace Modules\Comment\Domain\Exception;

use Modules\Shared\Domain\Exception\NotFound;

final class CommentNotFound extends NotFound
{
    public static function create(): self
    {
        return new self('No comment with this id exists.');
    }
}
