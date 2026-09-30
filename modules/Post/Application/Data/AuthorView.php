<?php

declare(strict_types=1);

namespace Modules\Post\Application\Data;

use Spatie\LaravelData\Data;

final class AuthorView extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $username,
    ) {}
}
