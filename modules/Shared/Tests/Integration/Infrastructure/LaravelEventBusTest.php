<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Integration\Infrastructure;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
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

    private function event(string $widget): WidgetAssembled
    {
        return new WidgetAssembled($widget, new DateTimeImmutable);
    }
}
