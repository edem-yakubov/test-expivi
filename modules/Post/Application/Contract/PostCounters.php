<?php

declare(strict_types=1);

namespace Modules\Post\Application\Contract;

use Modules\Shared\Domain\Model\PostId;

/**
 * Like and comment counts per post (D15.1), read-only for other modules. They live in the cache (Redis), not in the
 * posts table: the likes and comments rows are the truth, and a count the cache doesn't hold is recounted from them.
 * Nobody outside the Post module changes a count: it moves them itself when a like or comment event arrives.
 */
interface PostCounters
{
    public function likes(PostId $postId): int;

    /**
     * The counts of several posts at once, for list pages.
     *
     * @param  list<PostId>  $postIds
     * @return array<string, array{likes: int, comments: int}> keyed by post id
     */
    public function countsOf(array $postIds): array;
}
