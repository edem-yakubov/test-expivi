<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Time;

use DateTimeImmutable;
use Illuminate\Support\Carbon;
use Modules\Shared\Application\Port\Clock;

/**
 * Wall-clock time through Carbon, so Laravel's time travel helpers (travelTo, freezeTime) work in tests.
 */
final readonly class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return Carbon::now()
            ->toDateTimeImmutable();
    }
}
