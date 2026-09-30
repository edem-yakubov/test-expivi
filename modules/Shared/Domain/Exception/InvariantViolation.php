<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Exception;

/**
 * A value or state change breaks a business rule (e.g. a post text that is too long).
 */
abstract class InvariantViolation extends DomainException {}
