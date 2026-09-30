<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Exception;

use RuntimeException;

/**
 * Base of every expected business error. The subclass category (not found, access denied, conflict, invariant
 * violation) decides how the error is presented to clients; the message is safe to show to them.
 */
abstract class DomainException extends RuntimeException
{
    /**
     * Stable, machine-readable code such as "post-not-found". It becomes part of the API contract (the problem
     * type), so it must not change once published. Derived from the class name unless overridden.
     */
    public function errorCode(): string
    {
        $separator = strrpos(static::class, '\\');
        $shortName = $separator === false ? static::class : substr(static::class, $separator + 1);

        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $shortName));
    }
}
