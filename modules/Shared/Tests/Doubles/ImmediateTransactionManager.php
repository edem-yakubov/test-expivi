<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Doubles;

use Closure;
use Modules\Shared\Application\Port\TransactionManager;

/**
 * Runs the work directly, for unit-testing handlers without a database.
 */
final class ImmediateTransactionManager implements TransactionManager
{
    public function run(Closure $work): mixed
    {
        return $work();
    }
}
