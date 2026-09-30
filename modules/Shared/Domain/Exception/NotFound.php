<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Exception;

/**
 * The requested thing does not exist, or is not visible to the actor.
 */
abstract class NotFound extends DomainException {}
