<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Integration\Infrastructure;

use Modules\Shared\Application\Port\Clock;
use Tests\TestCase;

final class SystemClockTest extends TestCase
{
    public function test_follows_laravel_time_travel(): void
    {
        $this->travelTo('2026-09-30 12:34:56');

        $this->assertSame('2026-09-30 12:34:56', $this->app->make(Clock::class)->now()->format('Y-m-d H:i:s'));
    }
}
