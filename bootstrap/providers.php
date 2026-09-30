<?php

use App\Providers\AppServiceProvider;
use Modules\Identity\Infrastructure\Provider\IdentityServiceProvider;
use Modules\Post\Infrastructure\Provider\PostServiceProvider;
use Modules\Shared\Infrastructure\Provider\SharedServiceProvider;

return [
    AppServiceProvider::class,

    // Modules
    SharedServiceProvider::class,
    IdentityServiceProvider::class,
    PostServiceProvider::class,
];
