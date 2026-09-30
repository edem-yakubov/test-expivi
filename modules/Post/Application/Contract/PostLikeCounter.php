<?php

declare(strict_types=1);

namespace Modules\Post\Application\Contract;

use Modules\Shared\Domain\Model\PostId;

/**
 * The Post module's contract for the Like module: whether a post exists, and its like counter. Increments and
 * decrements are atomic and meant to run in the same transaction as the like row they count.
 */
interface PostLikeCounter
{
    public function exists(PostId $postId): bool;

    /**
     * @return int the new count
     */
    public function increment(PostId $postId): int;

    /**
     * @return int the new count
     */
    public function decrement(PostId $postId): int;

    public function current(PostId $postId): int;
}
