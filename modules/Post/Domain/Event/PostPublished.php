<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Event;

use DateTimeImmutable;
use Modules\Post\Domain\Model\PostType;
use Modules\Shared\Domain\Event\DomainEvent;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class PostPublished implements DomainEvent
{
    public function __construct(
        public PostId $postId,
        public UserId $authorId,
        public PostType $type,
        private DateTimeImmutable $occurredAt,
    ) {}

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
