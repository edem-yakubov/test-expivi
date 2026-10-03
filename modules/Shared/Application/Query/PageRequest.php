<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Query;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * Query input of a cursor-paginated list: the cursor of the page to load and the page size.
 */
final class PageRequest extends Data
{
    public const DEFAULT_LIMIT = 20;

    public const MAX_LIMIT = 50;

    public function __construct(
        public ?string $cursor = null,
        #[Min(1), Max(self::MAX_LIMIT)]
        public int $limit = self::DEFAULT_LIMIT,
    ) {}
}
