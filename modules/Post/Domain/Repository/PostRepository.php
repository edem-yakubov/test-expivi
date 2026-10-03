<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Repository;

use Modules\Post\Domain\Model\Post;
use Modules\Shared\Domain\Model\PostId;

interface PostRepository
{
    /**
     * Stores a newly published post. Posts are immutable, so a post is saved once.
     */
    public function save(Post $post): void;

    public function byId(PostId $id): ?Post;

    /**
     * Removes the post and, through the database, everything owned by it (type rows, likes, comments).
     */
    public function remove(Post $post): void;

    /**
     * Loads the posts that exist among the ids and locks their rows until the transaction ends, so concurrent
     * deletions of the same posts wait for each other. Unknown ids are left out.
     *
     * @param  list<PostId>  $ids
     * @return list<Post>
     */
    public function lockForDeletion(array $ids): array;

    /**
     * Removes all the posts in one statement, with everything they own.
     *
     * @param  list<Post>  $posts
     */
    public function removeMany(array $posts): void;
}
