<?php

use App\Providers\AppServiceProvider;
use Modules\Identity\Infrastructure\Provider\IdentityServiceProvider;
use Modules\Like\Infrastructure\Provider\LikeServiceProvider;
use Modules\Media\Infrastructure\Provider\MediaServiceProvider;
use Modules\Post\Infrastructure\Provider\PostServiceProvider;
use Modules\Shared\Infrastructure\Provider\SharedServiceProvider;

return [
    AppServiceProvider::class,

    // Modules
    SharedServiceProvider::class,
    MediaServiceProvider::class,
    IdentityServiceProvider::class,
    PostServiceProvider::class,
    LikeServiceProvider::class,
];
