<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Collection;
use Modules\Post\Infrastructure\Cache\CachePostCounters;
use Modules\Shared\Domain\Model\PostId;
use stdClass;

/**
 * Recounts every post's likes and comments from their rows and replaces the cached counts (D15.1), e.g. after a
 * manual database edit. Not needed day to day: a count the cache lacks is recounted when it is next read, and cached
 * counts expire (posts.counters.ttl).
 */
final class ReconcileCountersCommand extends Command
{
    protected $signature = 'posts:reconcile-counters';

    protected $description = 'Recount post likes and comments from their rows and refresh the cached counts';

    public function handle(DatabaseManager $database, CachePostCounters $counters): int
    {
        $refreshed = 0;

        $database->connection()
            ->table('posts')
            ->select('id')
            ->chunkById(500, function (Collection $posts) use ($counters, &$refreshed): void {
                $postIds = $posts->map(fn (stdClass $post): PostId => PostId::fromString($post->id));
                $counters->refresh(array_values($postIds->all()));
                $refreshed += $posts->count();
            });

        $this->components->info(sprintf('Refreshed the counts of %d post(s).', $refreshed));

        return self::SUCCESS;
    }
}
