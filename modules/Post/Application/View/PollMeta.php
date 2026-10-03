<?php

declare(strict_types=1);

namespace Modules\Post\Application\View;

use Spatie\LaravelData\Data;

final class PollMeta extends Data
{
    public function __construct(
        public ?string $nextAfter,
        public bool $hasMore,
    ) {}
}
