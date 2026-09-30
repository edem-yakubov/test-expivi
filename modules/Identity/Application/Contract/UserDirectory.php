<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Contract;

use Modules\Shared\Domain\Model\UserId;

/**
 * The Identity module's contract for other modules: look users up.
 */
interface UserDirectory
{
    public function find(UserId $id): ?UserSummary;
}
