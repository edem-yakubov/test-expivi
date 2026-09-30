<?php

declare(strict_types=1);

namespace Modules\Media\Domain\Exception;

use Modules\Shared\Domain\Exception\Conflict;

final class ImageIsNotFailed extends Conflict
{
    public static function create(): self
    {
        return new self('Only images whose processing failed can be retried.');
    }
}
