<?php

declare(strict_types=1);

namespace Modules\Post\Application\Query;

use Modules\Post\Application\Port\PostReadModel;
use Modules\Post\Application\View\PostPage;
use Modules\Shared\Domain\Model\UserId;

final readonly class GetTimelineHandler
{
    public function __construct(private PostReadModel $posts) {}

    public function handle(Timeline $query, UserId $viewer): PostPage
    {
        $search = $query->q === null ? null : trim($query->q);

        return $this->posts->timeline($search === '' ? null : $search, $query->cursor, $query->limit, $viewer);
    }
}
