<?php

declare(strict_types=1);

namespace Modules\Comment\Application\Data;

use Spatie\LaravelData\Data;

final class CommentViewerFlags extends Data
{
    public function __construct(
        public bool $canDelete,
    ) {}
}
