<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Model;

use Modules\Shared\Domain\Event\DomainEvent;

/**
 * Consistency boundary of the domain model. Aggregates record what happened as domain events; the application
 * layer publishes them after the aggregate has been saved.
 */
abstract class AggregateRoot
{
    /** @var list<DomainEvent> */
    private array $recordedEvents = [];

    final protected function recordThat(DomainEvent $event): void
    {
        $this->recordedEvents[] = $event;
    }

    /**
     * Returns the recorded events in the order they happened and forgets them, so they are published once.
     *
     * @return list<DomainEvent>
     */
    final public function releaseEvents(): array
    {
        $events = $this->recordedEvents;
        $this->recordedEvents = [];

        return $events;
    }
}
