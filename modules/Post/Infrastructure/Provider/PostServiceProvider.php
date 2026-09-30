<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Provider;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Modules\Post\Application\Contract\PostLikeCounter;
use Modules\Post\Application\Query\PostReadModel;
use Modules\Post\Domain\Model\AllowedVideoHosts;
use Modules\Post\Domain\Repository\PostRepository;
use Modules\Post\Infrastructure\Console\ReconcileCountersCommand;
use Modules\Post\Infrastructure\Persistence\DatabasePostLikeCounter;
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
        PostLikeCounter::class => DatabasePostLikeCounter::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->bind(AllowedVideoHosts::class, fn (Application $app): AllowedVideoHosts => new AllowedVideoHosts(
            $app->make(Repository::class)->array('posts.video.allowed_hosts'),
        ));
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([ReconcileCountersCommand::class]);
        }
    }
}
