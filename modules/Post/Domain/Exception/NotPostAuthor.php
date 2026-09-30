<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Exception;

use Modules\Shared\Domain\Exception\AccessDenied;

final class NotPostAuthor extends AccessDenied
{
    public static function create(): self
    {
        return new self('Only the author can delete this post.');
    }
}
