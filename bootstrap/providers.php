<?php

use App\Providers\AppServiceProvider;
use Modules\Shared\Infrastructure\Provider\SharedServiceProvider;

return [
    AppServiceProvider::class,

    // Modules
    SharedServiceProvider::class,
];
