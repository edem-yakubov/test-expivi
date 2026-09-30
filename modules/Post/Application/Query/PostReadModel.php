<?php

declare(strict_types=1);

namespace Modules\Post\Application\Query;

use Modules\Post\Application\Data\PostView;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

/**
 * Read side for posts: returns ready-to-render views (author included) without hydrating aggregates.
 */
interface PostReadModel
{
    /**
     * @param  UserId  $viewer  the user asking, for viewer-specific flags such as can_delete
     */
    public function find(PostId $postId, UserId $viewer): ?PostView;
}
