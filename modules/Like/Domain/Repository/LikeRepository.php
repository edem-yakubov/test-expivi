<?php

declare(strict_types=1);

namespace Modules\Like\Domain\Repository;

use Modules\Like\Domain\Model\Like;
use Modules\Shared\Domain\Exception\PostNotFound;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

interface LikeRepository
{
    /**
     * Adds the like unless the user already likes the post. Safe under concurrency: of several simultaneous calls,
     * exactly one adds it.
     *
     * @return bool whether a like was actually added
     *
     * @throws PostNotFound when the post doesn't exist (anymore)
     */
    public function add(Like $like): bool;

    /**
     * @return bool whether a like was actually removed
     */
    public function remove(PostId $postId, UserId $userId): bool;
}
