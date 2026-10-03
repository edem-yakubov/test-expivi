<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Event;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\DatabaseManager;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Domain\Event\DomainEvent;
use Throwable;

/**
 * Dispatches domain events through Laravel's event dispatcher once the surrounding transaction commits. Outside a
 * transaction, events are dispatched immediately.
 *
 * By then the change is final, so a listener that fails (the cache or the queue is unreachable) must not turn a
 * request that succeeded into an error: the failure is reported and the remaining events are still dispatched.
 */
final readonly class LaravelEventBus implements EventBus
{
    public function __construct(
        private Dispatcher $dispatcher,
        private DatabaseManager $database,
        private ExceptionHandler $exceptions,
    ) {}

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->database->connection()
                ->afterCommit(function () use ($event): void {
                    try {
                        $this->dispatcher->dispatch($event);
                    } catch (Throwable $exception) {
                        $this->exceptions->report($exception);
                    }
                });
        }
    }
}
