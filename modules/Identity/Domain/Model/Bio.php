<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Model;

use Modules\Identity\Domain\Exception\InvalidBio;
use Stringable;

/**
 * Short self-description on the profile, at most 160 characters.
 */
final readonly class Bio implements Stringable
{
    public const MAX_LENGTH = 160;

    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        $trimmed = trim($value);

        if (mb_strlen($trimmed) > self::MAX_LENGTH) {
            throw InvalidBio::create();
        }

        return new self($trimmed);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
