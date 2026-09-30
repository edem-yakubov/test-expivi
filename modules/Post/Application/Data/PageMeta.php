<?php

declare(strict_types=1);

namespace Modules\Post\Application\Data;

use Spatie\LaravelData\Data;

final class PageMeta extends Data
{
    public function __construct(
        public ?string $nextCursor,
        public int $perPage,
    ) {}
}
