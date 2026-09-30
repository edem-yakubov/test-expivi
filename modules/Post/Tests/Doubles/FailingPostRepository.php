<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Doubles;

use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Repository\PostRepository;
use Modules\Shared\Domain\Model\PostId;
use RuntimeException;

/**
 * Simulates the database failing while a post is saved.
 */
final class FailingPostRepository implements PostRepository
{
    public function save(Post $post): void
    {
        throw new RuntimeException('database unavailable');
    }

    public function byId(PostId $id): ?Post
    {
        return null;
    }

    public function remove(Post $post): void {}
}
