<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Fixtures;

use DateTimeImmutable;
use Modules\Shared\Domain\Model\AggregateRoot;

final class Widget extends AggregateRoot
{
    public function assemble(string $name, DateTimeImmutable $now): void
    {
        $this->recordThat(new WidgetAssembled($name, $now));
    }
}
