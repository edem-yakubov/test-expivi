<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Exception;

use Modules\Shared\Domain\Model\Identifier;

final class InvalidIdentifier extends InvariantViolation
{
    /**
     * @param  class-string<Identifier>  $identifierClass
     */
    public static function of(string $identifierClass): self
    {
        $separator = strrpos($identifierClass, '\\');
        $shortName = $separator === false ? $identifierClass : substr($identifierClass, $separator + 1);
        $words = strtolower((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $shortName));

        return new self(sprintf('The given value is not a valid %s.', $words));
    }
}
