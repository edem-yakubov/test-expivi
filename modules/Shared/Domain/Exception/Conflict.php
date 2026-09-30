<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Exception;

/**
 * The action conflicts with the current state (e.g. a concurrent change).
 */
abstract class Conflict extends DomainException {}
