<?php

declare(strict_types=1);

namespace Modules\Identity\Infrastructure\Persistence;

use Illuminate\Database\DatabaseManager;
use Modules\Identity\Application\Data\ProfileCounts;
use Modules\Identity\Application\Port\UserStatistics;
use Modules\Shared\Domain\Model\UserId;
use stdClass;

/**
 * Profile counters in one query of three index-only counts. Reads the Post, Like and Comment modules' tables
 * read-only, as read models may. An application-level call into those modules would create a dependency cycle.
 */
final readonly class DatabaseUserStatistics implements UserStatistics
{
    public function __construct(private DatabaseManager $database) {}

    public function countsFor(UserId $userId): ProfileCounts
    {
        $row = $this->database->connection()
            ->selectOne(<<<'SQL'
            SELECT
                (SELECT COUNT(*) FROM posts WHERE author_id = :user) AS posts,
                (SELECT COUNT(*) FROM likes WHERE user_id = :user) AS liked_posts,
                (SELECT COUNT(*) FROM comments WHERE author_id = :user) AS comments
            SQL, ['user' => $userId->value]);

        return $row instanceof stdClass
            ? new ProfileCounts((int) $row->posts, (int) $row->liked_posts, (int) $row->comments)
            : new ProfileCounts(0, 0, 0);
    }
}
