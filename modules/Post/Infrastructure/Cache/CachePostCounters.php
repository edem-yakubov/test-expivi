<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Cache;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository as Config;
use Modules\Post\Application\Contract\CommentCounts;
use Modules\Post\Application\Contract\LikeCounts;
use Modules\Post\Application\Contract\PostCounters;
use Modules\Shared\Domain\Model\PostId;

/**
 * Keeps each post's counts in the cache (Redis outside the tests) as posts:{id}:likes and posts:{id}:comments
 * (D15.1). The likes and comments rows are the truth:
 *
 * - A change is an atomic INCRBY or DECRBY of the cached count. A count the cache doesn't hold is recounted from the
 *   rows instead (the change is already committed, so the recount includes it), which also gives the key its expiry.
 * - A list page reads all its counts in one round trip and recounts the missing ones with one grouped query per
 *   table.
 * - Counts expire after posts.counters.ttl seconds. That bounds any drift: a change lost between a commit and the
 *   cache update, or a recount racing with a change.
 *
 * The rows belong to the Like and Comment modules, so recounting asks them (LikeCounts, CommentCounts): this class
 * never reads their tables.
 */
final readonly class CachePostCounters implements PostCounters
{
    private const COUNTERS = ['likes', 'comments'];

    public function __construct(
        private Cache $cache,
        private LikeCounts $likeCounts,
        private CommentCounts $commentCounts,
        private Config $config,
    ) {}

    public function incrementLikes(PostId $postId): int
    {
        return $this->change($postId->value, 'likes', 1);
    }

    public function decrementLikes(PostId $postId): int
    {
        return $this->change($postId->value, 'likes', -1);
    }

    public function likes(PostId $postId): int
    {
        return $this->countsOf([$postId])[$postId->value]['likes'];
    }

    public function incrementComments(PostId $postId): int
    {
        return $this->change($postId->value, 'comments', 1);
    }

    public function decrementComments(PostId $postId): int
    {
        return $this->change($postId->value, 'comments', -1);
    }

    public function countsOf(array $postIds): array
    {
        $ids = array_values(array_unique(array_map(fn (PostId $postId): string => $postId->value, $postIds)));

        if ($ids === []) {
            return [];
        }

        $keys = [];

        foreach ($ids as $id) {
            foreach (self::COUNTERS as $counter) {
                $keys[] = $this->key($id, $counter);
            }
        }

        $cached = $this->cache->many($keys);
        $found = ['likes' => [], 'comments' => []];
        $missing = ['likes' => [], 'comments' => []];

        foreach ($ids as $id) {
            foreach (self::COUNTERS as $counter) {
                $value = $cached[$this->key($id, $counter)] ?? null;

                if (is_numeric($value)) {
                    $found[$counter][$id] = (int) $value;
                } else {
                    $missing[$counter][] = $id;
                }
            }
        }

        $likes = $found['likes'] + $this->recount('likes', $missing['likes']);
        $comments = $found['comments'] + $this->recount('comments', $missing['comments']);
        $counts = [];

        foreach ($ids as $id) {
            $counts[$id] = ['likes' => $likes[$id] ?? 0, 'comments' => $comments[$id] ?? 0];
        }

        return $counts;
    }

    /**
     * Recounts the given posts from their rows and replaces their cached counts (posts:reconcile-counters).
     *
     * @param  list<PostId>  $postIds
     */
    public function refresh(array $postIds): void
    {
        $ids = array_map(fn (PostId $postId): string => $postId->value, $postIds);

        foreach (self::COUNTERS as $counter) {
            $this->recount($counter, $ids);
        }
    }

    /**
     * Drops the cached counts of a deleted post.
     */
    public function forget(PostId $postId): void
    {
        foreach (self::COUNTERS as $counter) {
            $this->cache->forget($this->key($postId->value, $counter));
        }
    }

    /**
     * @param  'likes'|'comments'  $counter
     * @param  1|-1  $delta
     */
    private function change(string $postId, string $counter, int $delta): int
    {
        $key = $this->key($postId, $counter);

        // Incrementing a missing key would create it without an expiry: recount instead of changing it
        if (! is_numeric($this->cache->get($key))) {
            return $this->recount($counter, [$postId])[$postId];
        }

        $count = $delta > 0 ? $this->cache->increment($key) : $this->cache->decrement($key);

        // The count expired between the read and the change, so the change created the key (1 or -1): recount it
        if (! is_int($count) || $count < 0 || $count === $delta) {
            return $this->recount($counter, [$postId])[$postId];
        }

        return $count;
    }

    /**
     * Has the owning module count the rows of the given posts (one grouped query) and caches the counts, zeros
     * included.
     *
     * @param  'likes'|'comments'  $counter
     * @param  list<string>  $postIds
     * @return array<string, int>
     */
    private function recount(string $counter, array $postIds): array
    {
        if ($postIds === []) {
            return [];
        }

        $ids = array_map(fn (string $postId): PostId => PostId::fromString($postId), $postIds);
        $rows = $counter === 'likes' ? $this->likeCounts->forPosts($ids) : $this->commentCounts->forPosts($ids);

        $counts = [];
        $entries = [];

        foreach ($postIds as $postId) {
            $counts[$postId] = $rows[$postId] ?? 0;
            $entries[$this->key($postId, $counter)] = $counts[$postId];
        }

        $this->cache->putMany($entries, $this->config->integer('posts.counters.ttl'));

        return $counts;
    }

    private function key(string $postId, string $counter): string
    {
        return "posts:{$postId}:{$counter}";
    }
}
