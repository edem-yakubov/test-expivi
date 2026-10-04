<?php

declare(strict_types=1);

namespace Modules\Shared\Domain\Exception;

/**
 * The actor could not be identified from what they presented (e.g. a wrong password at login).
 */
abstract class AuthenticationFailed extends DomainException {}
