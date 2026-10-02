<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Persistence;

use Closure;
use Illuminate\Database\DatabaseManager;
use Modules\Shared\Application\Port\TransactionManager;

final readonly class LaravelTransactionManager implements TransactionManager
{
    public function __construct(private DatabaseManager $database) {}

    public function run(Closure $work): mixed
    {
        return $this->database->connection()
            ->transaction(static fn () => $work());
    }
}
