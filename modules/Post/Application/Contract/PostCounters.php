<?php

declare(strict_types=1);

namespace Modules\Post\Application\Contract;

use Modules\Shared\Domain\Model\PostId;

/**
 * Like and comment counts per post (D15.1). They live in the cache (Redis), not in the posts table: the likes and
 * comments rows are the truth, and a count the cache doesn't hold is recounted from them. Change a count only after
 * the like or comment has been committed, so a rolled-back change is never counted.
 */
interface PostCounters
{
    /**
     * @return int the new count
     */
    public function incrementLikes(PostId $postId): int;

    /**
     * @return int the new count
     */
    public function decrementLikes(PostId $postId): int;

    public function likes(PostId $postId): int;

    /**
     * @return int the new count
     */
    public function incrementComments(PostId $postId): int;

    /**
     * @return int the new count
     */
    public function decrementComments(PostId $postId): int;

    /**
     * The counts of several posts at once, for list pages.
     *
     * @param  list<PostId>  $postIds
     * @return array<string, array{likes: int, comments: int}> keyed by post id
     */
    public function countsOf(array $postIds): array;
}
