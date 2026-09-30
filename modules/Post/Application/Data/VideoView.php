<?php

declare(strict_types=1);

namespace Modules\Post\Application\Data;

use Spatie\LaravelData\Data;

final class VideoView extends Data
{
    public function __construct(
        public string $url,
        public ?string $provider,
    ) {}
}
