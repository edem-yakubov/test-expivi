<?php

declare(strict_types=1);

namespace Modules\Post\Application\Contract;

use Modules\Shared\Domain\Model\PostId;

/**
 * The Post module's denormalised counters. Changes are atomic and meant to run in the same transaction as the row
 * they count (a like, a comment), so a counter always equals the number of rows.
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
}
