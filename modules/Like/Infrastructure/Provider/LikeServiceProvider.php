<?php

declare(strict_types=1);

namespace Modules\Like\Infrastructure\Provider;

use Modules\Like\Domain\Repository\LikeRepository;
use Modules\Like\Infrastructure\Persistence\DatabaseLikeCounts;
use Modules\Like\Infrastructure\Persistence\EloquentLikeRepository;
use Modules\Post\Application\Contract\LikeCounts;
use Modules\Shared\Infrastructure\Provider\ModuleServiceProvider;

final class LikeServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        LikeRepository::class => EloquentLikeRepository::class,
        LikeCounts::class => DatabaseLikeCounts::class,
    ];
}
