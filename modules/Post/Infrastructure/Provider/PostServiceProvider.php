<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Provider;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Post\Application\Contract\PostCounters;
use Modules\Post\Application\Contract\PostDirectory;
use Modules\Post\Application\Port\LatestPostTracker;
use Modules\Post\Application\Query\PostReadModel;
use Modules\Post\Domain\Event\PostPublished;
use Modules\Post\Domain\Model\AllowedVideoHosts;
use Modules\Post\Domain\Repository\PostRepository;
use Modules\Post\Infrastructure\Cache\CacheLatestPostTracker;
use Modules\Post\Infrastructure\Console\ReconcileCountersCommand;
use Modules\Post\Infrastructure\Listener\RecordLatestPublishedPost;
use Modules\Post\Infrastructure\Persistence\DatabasePostCounters;
use Modules\Post\Infrastructure\Persistence\DatabasePostDirectory;
use Modules\Post\Infrastructure\Persistence\DatabasePostReadModel;
use Modules\Post\Infrastructure\Persistence\EloquentPostRepository;
use Modules\Shared\Infrastructure\Provider\ModuleServiceProvider;

final class PostServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        PostRepository::class => EloquentPostRepository::class,
        PostReadModel::class => DatabasePostReadModel::class,
        PostDirectory::class => DatabasePostDirectory::class,
        PostCounters::class => DatabasePostCounters::class,
        LatestPostTracker::class => CacheLatestPostTracker::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->bind(AllowedVideoHosts::class, fn (Application $app): AllowedVideoHosts => new AllowedVideoHosts(
            $app->make(Repository::class)
                ->array('posts.video.allowed_hosts'),
        ));
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(PostPublished::class, RecordLatestPublishedPost::class);

        // A client polling every few seconds stays far below this; it only stops runaway loops
        RateLimiter::for(
            'poll',
            fn (Request $request): Limit => Limit::perMinute(
                120
            )
                ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip()))
        );

        if ($this->app->runningInConsole()) {
            $this->commands([ReconcileCountersCommand::class]);
        }
    }
}
