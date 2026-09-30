<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Doubles;

use Modules\Identity\Application\Data\ProfileCounts;
use Modules\Identity\Application\Port\UserStatistics;
use Modules\Shared\Domain\Model\UserId;

final class ZeroUserStatistics implements UserStatistics
{
    public function countsFor(UserId $userId): ProfileCounts
    {
        return new ProfileCounts(0, 0, 0);
    }
}
