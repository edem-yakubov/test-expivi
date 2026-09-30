<?php

declare(strict_types=1);

namespace Modules\Comment\Domain\Exception;

use Modules\Shared\Domain\Exception\AccessDenied;

final class NotCommentAuthor extends AccessDenied
{
    public static function create(): self
    {
        return new self('Only the author can delete this comment.');
    }
}
