<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Doubles;

use DateTimeImmutable;
use Modules\Shared\Application\Port\Clock;

final class FrozenClock implements Clock
{
    public function __construct(private DateTimeImmutable $now = new DateTimeImmutable('2026-09-30 12:00:00')) {}

    public function now(): DateTimeImmutable
    {
        return $this->now;
    }
}
