<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Console;

/**
 * Where make:module writes: the modules directory, and the providers file it registers new module providers in.
 * Bound to the application's paths; tests point it at a temporary directory.
 */
final readonly class ModulePaths
{
    public function __construct(
        public string $modules,
        public string $providersFile,
    ) {}
}
