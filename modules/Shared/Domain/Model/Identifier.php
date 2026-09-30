<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Model;

use Modules\Shared\Domain\Exception\InvalidIdentifier;
use Ramsey\Uuid\Uuid;
use Stringable;

/**
 * Identity of an aggregate: a UUID generated in the domain, so an aggregate knows its identity before it is
 * persisted. New identities are UUID v7, whose leading bits are a millisecond timestamp: they sort by creation
 * time and keep B-tree inserts sequential.
 */
abstract readonly class Identifier implements Stringable
{
    private const CANONICAL_UUID = '/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i';

    final private function __construct(public string $value) {}

    public static function generate(): static
    {
        return new static(Uuid::uuid7()->toString());
    }

    /**
     * @throws InvalidIdentifier when the value is not a UUID in canonical 8-4-4-4-12 form
     */
    public static function fromString(string $value): static
    {
        if (preg_match(self::CANONICAL_UUID, $value) !== 1) {
            throw InvalidIdentifier::of(static::class);
        }

        return new static(strtolower($value));
    }

    public function equals(self $other): bool
    {
        return $other::class === static::class && $other->value === $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
