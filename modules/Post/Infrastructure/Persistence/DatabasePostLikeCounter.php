<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence;

use Illuminate\Database\DatabaseManager;
use Modules\Post\Application\Contract\PostLikeCounter;
use Modules\Shared\Domain\Model\PostId;
use stdClass;

/**
 * Atomic counter updates: "SET likes_count = likes_count ± 1 ... RETURNING" reads and writes in one statement under
 * the row lock, so concurrent likes on the same post never lose an update.
 */
final readonly class DatabasePostLikeCounter implements PostLikeCounter
{
    public function __construct(private DatabaseManager $database) {}

    public function exists(PostId $postId): bool
    {
        return $this->database->connection()->table('posts')->where('id', $postId->value)->exists();
    }

    public function increment(PostId $postId): int
    {
        return $this->change($postId, '+ 1');
    }

    public function decrement(PostId $postId): int
    {
        return $this->change($postId, '- 1');
    }

    public function current(PostId $postId): int
    {
        return (int) $this->database->connection()->table('posts')->where('id', $postId->value)->value('likes_count');
    }

    private function change(PostId $postId, string $delta): int
    {
        $row = $this->database->connection()->selectOne(
            "UPDATE posts SET likes_count = likes_count {$delta} WHERE id = ? RETURNING likes_count",
            [$postId->value],
        );

        return $row instanceof stdClass ? (int) $row->likes_count : 0;
    }
}
