<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Doubles;

use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Domain\Event\DomainEvent;

/**
 * Records published events, for asserting what a handler published.
 */
final class SpyEventBus implements EventBus
{
    /** @var list<DomainEvent> */
    public array $published = [];

    public function publish(DomainEvent ...$events): void
    {
        foreach ($events as $event) {
            $this->published[] = $event;
        }
    }
}
