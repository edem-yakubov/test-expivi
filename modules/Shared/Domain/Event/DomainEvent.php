<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Event;

use DateTimeImmutable;

/**
 * Something that happened in the domain. Events are immutable and serialisable (queued listeners receive them),
 * so they carry identifiers and scalar values, never aggregates.
 */
interface DomainEvent
{
    public function occurredAt(): DateTimeImmutable;
}
