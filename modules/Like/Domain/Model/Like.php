<?php

declare(strict_types=1);

namespace Modules\Like\Domain\Model;

use DateTimeImmutable;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

/**
 * A user likes a post. A user can like a given post at most once; the repository guarantees that even when several
 * requests arrive at the same time.
 */
final readonly class Like
{
    public function __construct(
        public LikeId $id,
        public PostId $postId,
        public UserId $userId,
        public DateTimeImmutable $likedAt,
    ) {}
}
