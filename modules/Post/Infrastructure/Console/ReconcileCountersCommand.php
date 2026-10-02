<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;

/**
 * Safety net for the denormalised counters: recomputes them from the rows they count and fixes any drift (after a
 * manual database edit, for example). Counters are kept exact by the application, so this normally fixes nothing.
 * Reads the Like and Comment modules' tables, read-only.
 */
final class ReconcileCountersCommand extends Command
{
    protected $signature = 'posts:reconcile-counters';

    protected $description = 'Recompute post like and comment counters from their rows and fix any drift';

    public function handle(DatabaseManager $database): int
    {
        $fixed = $database->connection()
            ->update(<<<'SQL'
            UPDATE posts
            SET likes_count = counted.likes, comments_count = counted.comments
            FROM (
                SELECT p.id,
                    (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS likes,
                    (SELECT COUNT(*) FROM comments c WHERE c.post_id = p.id) AS comments
                FROM posts p
            ) AS counted
            WHERE posts.id = counted.id
              AND (posts.likes_count <> counted.likes OR posts.comments_count <> counted.comments)
            SQL);

        $this->components->info(sprintf('Fixed %d post counter(s).', $fixed));

        return self::SUCCESS;
    }
}
