<?php

declare(strict_types=1);

namespace Modules\Post\Application\Port;

use Modules\Shared\Domain\Model\PostId;

/**
 * Remembers which post was committed most recently, so polling can answer "nothing new" without a database query.
 */
interface LatestPostTracker
{
    public function lastPublished(): ?PostId;

    public function record(PostId $postId): void;
}
