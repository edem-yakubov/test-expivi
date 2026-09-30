<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Cache;

use Illuminate\Contracts\Cache\Repository;
use Modules\Post\Application\Port\LatestPostTracker;
use Modules\Shared\Domain\Model\PostId;

/**
 * Keeps the most recently committed post id in the cache (Redis in Sail). If the cache is emptied, polling just
 * falls back to the database until the next post is published.
 */
final readonly class CacheLatestPostTracker implements LatestPostTracker
{
    private const KEY = 'posts:last-published';

    public function __construct(private Repository $cache) {}

    public function lastPublished(): ?PostId
    {
        $value = $this->cache->get(self::KEY);

        return is_string($value) ? PostId::fromString($value) : null;
    }

    public function record(PostId $postId): void
    {
        $this->cache->forever(self::KEY, $postId->value);
    }
}
