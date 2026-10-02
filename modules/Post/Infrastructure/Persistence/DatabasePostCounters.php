<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence;

use Illuminate\Database\DatabaseManager;
use Modules\Post\Application\Contract\PostCounters;
use Modules\Shared\Domain\Model\PostId;
use stdClass;

/**
 * Atomic counter updates: "SET x = x ± 1 ... RETURNING x" reads and writes in one statement under the row lock, so
 * concurrent changes on the same post never lose an update.
 */
final readonly class DatabasePostCounters implements PostCounters
{
    public function __construct(private DatabaseManager $database) {}

    public function incrementLikes(PostId $postId): int
    {
        return $this->change($postId, 'likes_count', '+ 1');
    }

    public function decrementLikes(PostId $postId): int
    {
        return $this->change($postId, 'likes_count', '- 1');
    }

    public function likes(PostId $postId): int
    {
        return (int) $this->database->connection()
            ->table('posts')
            ->where('id', $postId->value)
            ->value('likes_count');
    }

    public function incrementComments(PostId $postId): int
    {
        return $this->change($postId, 'comments_count', '+ 1');
    }

    public function decrementComments(PostId $postId): int
    {
        return $this->change($postId, 'comments_count', '- 1');
    }

    /**
     * @param  'likes_count'|'comments_count'  $counter
     * @param  '+ 1'|'- 1'  $delta
     */
    private function change(PostId $postId, string $counter, string $delta): int
    {
        $row = $this->database->connection()
            ->selectOne(
                "UPDATE posts SET {$counter} = {$counter} {$delta} WHERE id = ? RETURNING {$counter} AS value",
                [$postId->value],
            );

        return $row instanceof stdClass ? (int) $row->value : 0;
    }
}
