<?php

declare(strict_types=1);

namespace Modules\Shared\Application\Port;

use Closure;

interface TransactionManager
{
    /**
     * Runs the work in a database transaction: commits when it returns, rolls back and rethrows when it throws.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function run(Closure $work): mixed;
}
