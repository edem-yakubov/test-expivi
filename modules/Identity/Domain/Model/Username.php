<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Model;

use Modules\Identity\Domain\Exception\InvalidUsername;
use Stringable;

/**
 * Public handle (like @jane_doe): 3 to 30 letters, digits or underscores. Shown as typed, but unique regardless of
 * case, so "Jane" and "jane" can't both exist.
 */
final readonly class Username implements Stringable
{
    public const PATTERN = '/\A[A-Za-z0-9_]{3,30}\z/';

    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        if (preg_match(self::PATTERN, $value) !== 1) {
            throw InvalidUsername::create();
        }

        return new self($value);
    }

    public function equals(self $other): bool
    {
        return strtolower($this->value) === strtolower($other->value);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
