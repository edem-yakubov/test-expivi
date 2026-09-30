<?php

declare(strict_types=1);

namespace Modules\Like\Infrastructure\Provider;

use Modules\Like\Domain\Repository\LikeRepository;
use Modules\Like\Infrastructure\Persistence\DatabaseLikeRepository;
use Modules\Shared\Infrastructure\Provider\ModuleServiceProvider;

final class LikeServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        LikeRepository::class => DatabaseLikeRepository::class,
    ];
}
