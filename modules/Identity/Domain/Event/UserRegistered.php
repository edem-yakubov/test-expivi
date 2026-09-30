<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Event;

use DateTimeImmutable;
use Modules\Shared\Domain\Event\DomainEvent;
use Modules\Shared\Domain\Model\UserId;

final readonly class UserRegistered implements DomainEvent
{
    public function __construct(
        public UserId $userId,
        private DateTimeImmutable $occurredAt,
    ) {}

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
