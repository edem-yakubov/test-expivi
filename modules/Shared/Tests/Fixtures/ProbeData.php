<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Fixtures;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

final class ProbeData extends Data
{
    public function __construct(
        #[Max(10)]
        public string $text,
    ) {}
}
