<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Provider;

use Illuminate\Contracts\Foundation\CachesRoutes;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base provider every module extends (from modules/<Module>/Infrastructure/Provider/). Port-to-adapter bindings
 * go in the $bindings property; boot() picks up the module's migrations and its API routes, which are served under
 * /api/v1 with the "api" middleware group.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadModuleMigrations();
        $this->loadModuleRoutes();
    }

    protected function modulePath(string $path = ''): string
    {
        $root = dirname((string) (new ReflectionClass(static::class))->getFileName(), 3);

        return $path === '' ? $root : $root.DIRECTORY_SEPARATOR.$path;
    }

    private function loadModuleMigrations(): void
    {
        $migrations = $this->modulePath('Infrastructure/Persistence/Migrations');

        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }
    }

    private function loadModuleRoutes(): void
    {
        $routes = $this->modulePath('Infrastructure/Http/routes.php');

        if (! is_file($routes) || ($this->app instanceof CachesRoutes && $this->app->routesAreCached())) {
            return;
        }

        Route::middleware('api')->prefix('api/v1')->group($routes);
    }
}
