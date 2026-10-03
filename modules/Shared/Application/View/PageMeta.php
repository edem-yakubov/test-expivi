<?php

declare(strict_types=1);

namespace Modules\Shared\Application\View;

use Spatie\LaravelData\Data;

/**
 * Paging information of a cursor-paginated list: pass next_cursor as "cursor" to load the next page (null on the last).
 */
final class PageMeta extends Data
{
    public function __construct(
        public ?string $nextCursor,
        public int $perPage,
    ) {}
}
