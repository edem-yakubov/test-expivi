<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Exception;

/**
 * A value or state change breaks a business rule (e.g. a post text that is too long).
 *
 * @phpstan-consistent-constructor
 */
abstract class InvariantViolation extends DomainException
{
    private ?string $field = null;

    /**
     * Creates the violation for one input field, so clients can show the message next to that field (it is
     * rendered like a validation error).
     */
    public static function forField(string $field, string $message): static
    {
        $violation = new static($message);
        $violation->field = $field;

        return $violation;
    }

    public function field(): ?string
    {
        return $this->field;
    }
}
