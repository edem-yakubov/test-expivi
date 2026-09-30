<?php

declare(strict_types=1);

namespace Modules\Media\Application\Contract;

use Spatie\LaravelData\Data;

final class ThumbnailUrls extends Data
{
    public function __construct(
        public string $small,
        public string $medium,
    ) {}
}
