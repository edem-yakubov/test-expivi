<?php

declare(strict_types=1);

namespace Modules\Post\Application\Contract;

use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

/**
 * The Post module's contract for modules that act on posts (likes, comments): does a post exist, and who wrote it.
 */
interface PostDirectory
{
    /**
     * @return UserId|null the author, or null when there is no such post
     */
    public function authorOf(PostId $postId): ?UserId;
}
