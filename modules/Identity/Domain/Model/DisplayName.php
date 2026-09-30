<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Model;

use Modules\Identity\Domain\Exception\InvalidDisplayName;
use Stringable;

/**
 * The name shown next to posts and comments, 1 to 50 characters.
 */
final readonly class DisplayName implements Stringable
{
    public const MAX_LENGTH = 50;

    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        $trimmed = trim($value);

        if ($trimmed === '' || mb_strlen($trimmed) > self::MAX_LENGTH) {
            throw InvalidDisplayName::create();
        }

        return new self($trimmed);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
