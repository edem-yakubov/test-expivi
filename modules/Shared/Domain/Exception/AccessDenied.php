<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Exception;

/**
 * The actor is known but not allowed to perform the action (e.g. deleting someone else's post).
 */
abstract class AccessDenied extends DomainException {}
