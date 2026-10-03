<?php

declare(strict_types=1);

namespace Modules\Post\Application\View;

use Spatie\LaravelData\Data;

/**
 * Posts published since the client's last poll, newest first. The list may repeat posts the client already has
 * (see the overlap window in PollNewPostsHandler): clients de-duplicate by id. has_more means there were more new
 * posts than one poll returns; the client should reload the timeline instead.
 */
final class PollResult extends Data
{
    /**
     * A plain array rather than a DataCollection: collections get the global "data" wrap, which would nest it twice.
     *
     * @param  list<PostView>  $data
     */
    public function __construct(
        public array $data,
        public PollMeta $meta,
    ) {}
}
