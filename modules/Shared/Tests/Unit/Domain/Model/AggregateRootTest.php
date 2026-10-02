<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Unit\Domain\Model;

use DateTimeImmutable;
use Modules\Shared\Tests\Fixtures\Widget;
use Modules\Shared\Tests\Fixtures\WidgetAssembled;
use PHPUnit\Framework\TestCase;

final class AggregateRootTest extends TestCase
{
    public function test_recorded_events_are_released_in_order_and_only_once(): void
    {
        $widget = new Widget;
        $now = new DateTimeImmutable('2026-09-30 12:00:00');

        $widget->assemble('first', $now);
        $widget->assemble('second', $now);

        $events = $widget->releaseEvents();

        $this->assertContainsOnlyInstancesOf(WidgetAssembled::class, $events);
        $this->assertSame(
            ['first', 'second'],
            array_map(fn (WidgetAssembled $event): string => $event->widget, $events)
        );
        $this->assertSame([], $widget->releaseEvents());
    }
}
