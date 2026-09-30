<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Provider;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Infrastructure\Event\LaravelEventBus;
use Modules\Shared\Infrastructure\Persistence\LaravelTransactionManager;
use Modules\Shared\Infrastructure\Time\SystemClock;

final class SharedServiceProvider extends ModuleServiceProvider
{
    /**
     * Plain bindings, not singletons: the adapters are cheap, and a fresh event bus always sees the current
     * dispatcher (Event::fake() swaps it in tests).
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        TransactionManager::class => LaravelTransactionManager::class,
        EventBus::class => LaravelEventBus::class,
        Clock::class => SystemClock::class,
    ];

    public function boot(): void
    {
        parent::boot();

        // Outside production, fail loudly on lazy loading (N+1), missing attributes and silently dropped writes
        Model::shouldBeStrict(! $this->app->isProduction());

        // Polymorphic columns store short aliases ("user"), never class names; each module registers its own
        Relation::requireMorphMap();
    }
}
