<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Fixtures;

use DateTimeImmutable;
use Modules\Shared\Domain\Event\DomainEvent;

final readonly class WidgetAssembled implements DomainEvent
{
    public function __construct(
        public string $widget,
        private DateTimeImmutable $occurredAt,
    ) {}

    public function occurredAt(): DateTimeImmutable
    {
        return $this->occurredAt;
    }
}
