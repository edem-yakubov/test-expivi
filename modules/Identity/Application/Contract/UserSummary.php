<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Contract;

use Modules\Shared\Domain\Model\UserId;

/**
 * What other modules may know about a user, e.g. to address an email. Includes the (private) email address, so it is
 * for internal use, never for API responses.
 */
final readonly class UserSummary
{
    public function __construct(
        public UserId $id,
        public string $name,
        public string $username,
        public string $email,
    ) {}
}
