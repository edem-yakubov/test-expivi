<?php

declare(strict_types=1);

namespace Modules\Like\Application\Data;

use Spatie\LaravelData\Data;

/**
 * The viewer's like on a post and the post's new like count, so clients can update the card without refetching.
 */
final class LikeStateView extends Data
{
    public function __construct(
        public string $postId,
        public bool $liked,
        public int $likesCount,
    ) {}
}
