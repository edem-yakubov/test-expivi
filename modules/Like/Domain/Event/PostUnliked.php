<?php

declare(strict_types=1);

namespace Modules\Like\Domain\Event;

use DateTimeImmutable;
use Modules\Shared\Domain\Event\DomainEvent;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class PostUnliked implements DomainEvent
{
    public function __construct(
        public PostId $postId,
        public UserId $userId,
        private DateTimeImmutable $occurredAt,
    ) {}

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
