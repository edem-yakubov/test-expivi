<?php

declare(strict_types=1);

namespace Modules\Comment\Domain\Event;

use DateTimeImmutable;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Shared\Domain\Event\DomainEvent;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class CommentPlaced implements DomainEvent
{
    public function __construct(
        public CommentId $commentId,
        public PostId $postId,
        public UserId $commenterId,
        public UserId $postAuthorId,
        private DateTimeImmutable $occurredAt,
    ) {}

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }

    public function isOnOwnPost(): bool
    {
        return $this->commenterId->equals($this->postAuthorId);
    }
}
