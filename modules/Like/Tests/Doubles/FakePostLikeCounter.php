<?php

declare(strict_types=1);

namespace Modules\Like\Tests\Doubles;

use Modules\Post\Application\Contract\PostLikeCounter;
use Modules\Shared\Domain\Model\PostId;

final class FakePostLikeCounter implements PostLikeCounter
{
    /** @var array<string, int> */
    private array $counts = [];

    public function addPost(PostId $postId): void
    {
        $this->counts[$postId->value] = 0;
    }

    public function exists(PostId $postId): bool
    {
        return isset($this->counts[$postId->value]);
    }

    public function increment(PostId $postId): int
    {
        return ++$this->counts[$postId->value];
    }

    public function decrement(PostId $postId): int
    {
        return --$this->counts[$postId->value];
    }

    public function current(PostId $postId): int
    {
        return $this->counts[$postId->value] ?? 0;
    }
}
