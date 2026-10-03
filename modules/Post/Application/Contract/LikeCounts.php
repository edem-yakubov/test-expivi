<?php

declare(strict_types=1);

namespace Modules\Post\Application\Contract;

use Modules\Shared\Domain\Model\PostId;

/**
 * How many likes each post has, counted from the rows. The Post module asks for it when its cached count is missing
 * (D15.1); the Like module, which owns the rows, implements it.
 */
interface LikeCounts
{
    /**
     * One grouped query for all the posts. Posts without likes are left out.
     *
     * @param  list<PostId>  $postIds
     * @return array<string, int> keyed by post id
     */
    public function forPosts(array $postIds): array;
}
