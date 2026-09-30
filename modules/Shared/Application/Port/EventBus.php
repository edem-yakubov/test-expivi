<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Port;

use Modules\Shared\Domain\Event\DomainEvent;

interface EventBus
{
    /**
     * Publishes domain events. Inside a transaction they are dispatched only after it commits, and never if it
     * rolls back, so listeners and queued jobs never act on state that doesn't exist.
     */
    public function publish(DomainEvent ...$events): void;
}
