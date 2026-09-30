<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Port;

use Modules\Identity\Application\Data\ProfileCounts;
use Modules\Shared\Domain\Model\UserId;

interface UserStatistics
{
    public function countsFor(UserId $userId): ProfileCounts;
}
