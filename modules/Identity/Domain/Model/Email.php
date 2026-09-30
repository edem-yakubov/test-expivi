<?php

declare(strict_types=1);

namespace Modules\Identity\Domain\Model;

use Modules\Identity\Domain\Exception\InvalidEmail;
use Stringable;

/**
 * Email address of an account, normalised to lower case so uniqueness can't be dodged with capital letters.
 */
final readonly class Email implements Stringable
{
    public const MAX_LENGTH = 254;

    private function __construct(public string $value) {}

    public static function fromString(string $value): self
    {
        $normalised = strtolower(trim($value));

        if (strlen($normalised) > self::MAX_LENGTH || filter_var($normalised, FILTER_VALIDATE_EMAIL) === false) {
            throw InvalidEmail::create();
        }

        return new self($normalised);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
