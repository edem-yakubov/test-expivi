<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Port;

use DateTimeImmutable;

final readonly class IssuedToken
{
    public function __construct(
        public string $plainTextToken,
        public ?DateTimeImmutable $expiresAt,
    ) {}
}
