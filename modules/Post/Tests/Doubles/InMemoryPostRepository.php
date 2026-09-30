<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Doubles;

use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Repository\PostRepository;
use Modules\Shared\Domain\Model\PostId;

final class InMemoryPostRepository implements PostRepository
{
    /** @var array<string, Post> */
    private array $posts = [];

    public function save(Post $post): void
    {
        $this->posts[$post->id->value] = $post;
    }

    public function byId(PostId $id): ?Post
    {
        return $this->posts[$id->value] ?? null;
    }

    public function remove(Post $post): void
    {
        unset($this->posts[$post->id->value]);
    }

    public function lockForDeletion(array $ids): array
    {
        $posts = [];

        foreach ($ids as $id) {
            if (isset($this->posts[$id->value])) {
                $posts[] = $this->posts[$id->value];
            }
        }

        return $posts;
    }

    public function removeMany(array $posts): void
    {
        foreach ($posts as $post) {
            unset($this->posts[$post->id->value]);
        }
    }

    /**
     * @return list<Post>
     */
    public function all(): array
    {
        return array_values($this->posts);
    }
}
