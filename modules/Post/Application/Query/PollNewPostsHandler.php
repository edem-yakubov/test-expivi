<?php

declare(strict_types=1);

namespace Modules\Post\Application\Query;

use Modules\Post\Application\Port\LatestPostTracker;
use Modules\Post\Application\Port\PostReadModel;
use Modules\Post\Application\View\PollMeta;
use Modules\Post\Application\View\PollResult;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

/**
 * Which posts are new for the polling client? The client says what it has (the post id it got as next_after), so
 * the server keeps no per-client state:
 *
 * - Fast path: if that is still the most recently committed post, nothing was published since. Answered from the
 *   cache, without touching the database.
 * - Otherwise: posts with a newer id. Ids are UUID v7, ordered by creation time, but a post can commit a few
 *   milliseconds after a newer one; to never miss it, the query reaches OVERLAP_MILLISECONDS further back and clients
 *   de-duplicate by id.
 */
final readonly class PollNewPostsHandler
{
    public const OVERLAP_MILLISECONDS = 2000;

    public const LIMIT = 50;

    public function __construct(
        private PostReadModel $posts,
        private LatestPostTracker $latest,
    ) {}

    public function handle(Poll $query, UserId $viewer): PollResult
    {
        $after = $query->after === null ? null : PostId::fromString($query->after);
        $lastPublished = $this->latest->lastPublished();

        if ($after !== null && $lastPublished !== null && $lastPublished->equals($after)) {
            return new PollResult([], new PollMeta($after->value, hasMore: false));
        }

        $new = $this->posts->newerThan($after, self::OVERLAP_MILLISECONDS, self::LIMIT, $viewer);

        return new PollResult($new['posts'], new PollMeta(
            nextAfter: $lastPublished->value ?? ($new['posts'][0]->id ?? $after?->value),
            hasMore: $new['hasMore'],
        ));
    }
}
