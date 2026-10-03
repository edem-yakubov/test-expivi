<?php

declare(strict_types=1);

namespace Modules\Comment\Application\View;

use Modules\Shared\Application\View\PageMeta;
use Spatie\LaravelData\Data;

final class CommentPage extends Data
{
    /**
     * A plain array rather than a DataCollection: collections get the global "data" wrap, which would nest it twice.
     *
     * @param  list<CommentView>  $data
     */
    public function __construct(
        public array $data,
        public PageMeta $meta,
    ) {}
}
