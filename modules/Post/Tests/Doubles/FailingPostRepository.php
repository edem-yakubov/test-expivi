<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Doubles;

use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Repository\PostRepository;
use Modules\Shared\Domain\Model\PostId;
use RuntimeException;

/**
 * Simulates the database failing while posts are saved or removed.
 */
final class FailingPostRepository implements PostRepository
{
    /**
     * @param  list<Post>  $lockable  what lockForDeletion() finds before the removal fails
     */
    public function __construct(private readonly array $lockable = []) {}

    public function save(Post $post): void
    {
        throw new RuntimeException('database unavailable');
    }

    public function byId(PostId $id): ?Post
    {
        return null;
    }

    public function remove(Post $post): void {}

    public function lockForDeletion(array $ids): array
    {
        return $this->lockable;
    }

    public function removeMany(array $posts): void
    {
        throw new RuntimeException('database unavailable');
    }
}
