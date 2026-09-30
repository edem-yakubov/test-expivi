<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Repository;

use Modules\Post\Domain\Model\Post;
use Modules\Shared\Domain\Model\PostId;

interface PostRepository
{
    public function save(Post $post): void;

    public function byId(PostId $id): ?Post;

    /**
     * Removes the post and, through the database, everything owned by it (type rows, likes, comments).
     */
    public function remove(Post $post): void;
}
