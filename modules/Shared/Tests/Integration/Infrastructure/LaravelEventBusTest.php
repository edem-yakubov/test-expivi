<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Integration\Infrastructure;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Tests\Fixtures\WidgetAssembled;
use RuntimeException;
use Tests\TestCase;

final class LaravelEventBusTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatches_immediately_outside_a_transaction(): void
    {
        Event::fake([WidgetAssembled::class]);

        $this->app->make(EventBus::class)
            ->publish($this->event('outside'));

        Event::assertDispatched(
            WidgetAssembled::class,
            fn (WidgetAssembled $event): bool => $event->widget === 'outside'
        );
    }

    public function test_dispatches_only_after_the_transaction_commits(): void
    {
        Event::fake([WidgetAssembled::class]);
        $bus = $this->app->make(EventBus::class);

        $this->app->make(TransactionManager::class)
            ->run(function () use ($bus): void {
                $bus->publish($this->event('committed'));

                Event::assertNotDispatched(WidgetAssembled::class);
            });

        Event::assertDispatched(
            WidgetAssembled::class,
            fn (WidgetAssembled $event): bool => $event->widget === 'committed'
        );
    }

    public function test_never_dispatches_when_the_transaction_rolls_back(): void
    {
        Event::fake([WidgetAssembled::class]);
        $bus = $this->app->make(EventBus::class);

        try {
            $this->app->make(TransactionManager::class)
                ->run(function () use ($bus): never {
                    $bus->publish($this->event('rolled-back'));

                    throw new RuntimeException('boom');
                });
        } catch (RuntimeException) {
            // expected
        }

        Event::assertNotDispatched(WidgetAssembled::class);
    }

    public function test_a_failing_listener_is_reported_and_does_not_fail_the_committed_work(): void
    {
        Exceptions::fake();
        $heard = [];
        Event::listen(WidgetAssembled::class, function (WidgetAssembled $event) use (&$heard): void {
            $heard[] = $event->widget;

            throw new RuntimeException('The cache is down.');
        });
        $bus = $this->app->make(EventBus::class);

        $result = $this->app->make(TransactionManager::class)
            ->run(function () use ($bus): string {
                $bus->publish($this->event('first'), $this->event('second'));

                return 'committed';
            });

        $this->assertSame('committed', $result);
        $this->assertSame(['first', 'second'], $heard);
        Exceptions::assertReported(RuntimeException::class);
    }

    private function event(string $widget): WidgetAssembled
    {
        return new WidgetAssembled($widget, new DateTimeImmutable);
    }
}
