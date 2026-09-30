<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;

/**
 * Safety net for the denormalised counters: recomputes them from the rows they count and fixes any drift (after a
 * manual database edit, for example). Counters are kept exact by the application, so this normally fixes nothing.
 */
final class ReconcileCountersCommand extends Command
{
    protected $signature = 'posts:reconcile-counters';

    protected $description = 'Recompute post like counters from the likes table and fix any drift';

    public function handle(DatabaseManager $database): int
    {
        $fixed = $database->connection()->update(<<<'SQL'
            UPDATE posts
            SET likes_count = counted.likes
            FROM (
                SELECT p.id, COUNT(l.id) AS likes
                FROM posts p
                LEFT JOIN likes l ON l.post_id = p.id
                GROUP BY p.id
            ) AS counted
            WHERE posts.id = counted.id AND posts.likes_count <> counted.likes
            SQL);

        $this->components->info(sprintf('Fixed %d post counter(s).', $fixed));

        return self::SUCCESS;
    }
}
