<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Port;

use DateTimeImmutable;

/**
 * Source of the current time. Handlers read it and pass it into the domain, which keeps the domain deterministic.
 */
interface Clock
{
    public function now(): DateTimeImmutable;
}
