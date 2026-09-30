<?php

declare(strict_types=1);

namespace Modules\Post\Application\Data;

use Spatie\LaravelData\Data;

/**
 * Flags that depend on who is looking at the post, grouped so clients (and caches) can tell them apart.
 */
final class ViewerFlags extends Data
{
    public function __construct(
        public bool $canDelete,
        public bool $hasLiked,
    ) {}
}
