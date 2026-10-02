<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Integration\Infrastructure;

use Closure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Shared\Application\Port\TransactionManager;
use RuntimeException;
use Tests\TestCase;
use Throwable;

final class LaravelTransactionManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // PostgreSQL DDL is transactional: RefreshDatabase rolls this table back after each test
        Schema::create('transaction_probes', function (Blueprint $table): void {
            $table->string('name')
                ->primary();
        });
    }

    public function test_commits_the_work_and_returns_its_result(): void
    {
        $result = $this->app->make(TransactionManager::class)
            ->run(function (): string {
                DB::table('transaction_probes')
                    ->insert(['name' => 'committed']);

                return 'done';
            });

        $this->assertSame('done', $result);
        $this->assertDatabaseHas('transaction_probes', ['name' => 'committed']);
    }

    public function test_rolls_back_and_rethrows_when_the_work_fails(): void
    {
        $failure = $this->failureOf(function (): never {
            DB::table('transaction_probes')
                ->insert(['name' => 'rolled-back']);

            throw new RuntimeException('boom');
        });

        $this->assertInstanceOf(RuntimeException::class, $failure);
        $this->assertSame('boom', $failure->getMessage());
        $this->assertDatabaseMissing('transaction_probes', ['name' => 'rolled-back']);
    }

    /**
     * Runs the work through the transaction manager and returns what it threw, or null if it didn't throw.
     */
    private function failureOf(Closure $work): ?Throwable
    {
        try {
            $this->app->make(TransactionManager::class)
                ->run($work);
        } catch (Throwable $exception) {
            return $exception;
        }

        return null;
    }
}
