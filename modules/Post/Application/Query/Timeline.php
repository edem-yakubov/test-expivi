<?php

declare(strict_types=1);

namespace Modules\Post\Application\Query;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * Input for GET /posts: an optional search, the cursor of the page to load and the page size.
 */
final class Timeline extends Data
{
    public const DEFAULT_LIMIT = 20;

    public const MAX_LIMIT = 50;

    public function __construct(
        #[Max(100)]
        public ?string $q = null,
        public ?string $cursor = null,
        #[Min(1), Max(self::MAX_LIMIT)]
        public int $limit = self::DEFAULT_LIMIT,
    ) {}
}
