<?php

declare(strict_types=1);

namespace Modules\Comment\Domain\Event;

use DateTimeImmutable;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Shared\Domain\Event\DomainEvent;
use Modules\Shared\Domain\Model\PostId;

final readonly class CommentDeleted implements DomainEvent
{
    public function __construct(
        public CommentId $commentId,
        public PostId $postId,
        private DateTimeImmutable $occurredAt,
    ) {}

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
