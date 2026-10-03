<?php

declare(strict_types=1);

namespace Modules\Post\Application\View;

use Modules\Shared\Application\View\PageMeta;
use Spatie\LaravelData\Data;

/**
 * One page of posts, newest first. meta.next_cursor loads the next (older) page and is null on the last one.
 */
final class PostPage extends Data
{
    /**
     * A plain array rather than a DataCollection: collections get the global "data" wrap, which would nest it twice.
     *
     * @param  list<PostView>  $data
     */
    public function __construct(
        public array $data,
        public PageMeta $meta,
    ) {}
}
