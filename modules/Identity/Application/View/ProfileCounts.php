<?php

declare(strict_types=1);

namespace Modules\Identity\Application\View;

use Spatie\LaravelData\Data;

final class ProfileCounts extends Data
{
    public function __construct(
        public int $posts,
        public int $likedPosts,
        public int $comments,
    ) {}
}
