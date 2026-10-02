<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Event;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\DatabaseManager;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Domain\Event\DomainEvent;

/**
 * Dispatches domain events through Laravel's event dispatcher once the surrounding transaction commits. Outside a
 * transaction, events are dispatched immediately.
 */
final readonly class LaravelEventBus implements EventBus
{
    public function __construct(
        private Dispatcher $dispatcher,
        private DatabaseManager $database,
    ) {}

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->database->connection()
                ->afterCommit(fn () => $this->dispatcher->dispatch($event));
        }
    }
}
