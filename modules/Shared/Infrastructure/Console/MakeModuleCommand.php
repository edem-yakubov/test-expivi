<?php

declare(strict_types=1);

namespace Modules\Shared\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use PhpToken;

/**
 * Scaffolds a module: the layout from AGENTS.md, a provider registered in bootstrap/providers.php and a Makefile
 * that runs the root Makefile's targets for the module, plus optional skeletons for one aggregate (D12.1). Files
 * that already exist are kept, so it also adds pieces to an existing module (D12.2). --force overwrites them, except
 * the provider and routes.php, which hold the whole module's wiring.
 */
final class MakeModuleCommand extends Command
{
    private const STUBS = __DIR__.'/stubs/module';

    private const STUDLY_NAME = '/\A[A-Z][A-Za-z0-9]*\z/';

    /**
     * Folders of a new module. The ones no file lands in get a .gitkeep, so git keeps the layout.
     */
    private const LAYOUT = [
        'Domain/Model',
        'Domain/Event',
        'Domain/Repository',
        'Domain/Exception',
        'Application/Command',
        'Application/Query',
        'Application/View',
        'Infrastructure/Http',
        'Infrastructure/Persistence/Migrations',
        'Tests/Unit',
        'Tests/Integration',
        'Tests/Feature',
    ];

    protected $signature = 'make:module
        {name : The module name, e.g. Blog}
        {--model= : An aggregate: domain model, id, repository and Eloquent adapter (default: singular module name)}
        {--migration : A create-table migration for the model}
        {--factory : A factory for the Eloquent model (implies --model)}
        {--controller : An empty controller for the model, and the module routes file}
        {--all : Same as --model --migration --factory --controller}
        {--force : Overwrite existing files, except the provider and routes.php}';

    protected $description = 'Create a module, or add pieces to an existing one';

    private string $moduleDirectory = '';

    /**
     * @var array<string, string>
     */
    private array $placeholders = [];

    public function __construct(private readonly Filesystem $files)
    {
        parent::__construct();
    }

    public function handle(ModulePaths $paths): int
    {
        $module = Str::studly((string) $this->argument('name'));
        $model = Str::studly((string) ($this->option('model') ?: Str::singular($module)));

        foreach (['module' => $module, 'model' => $model] as $kind => $name) {
            if (preg_match(self::STUDLY_NAME, $name) !== 1) {
                $this->components->error(
                    "The {$kind} name [{$name}] must start with a letter and contain only letters and digits."
                );

                return self::FAILURE;
            }
        }

        // The model is also a bare class name, so it can't be a PHP keyword (class List {} doesn't compile)
        if ($model === 'Model' || ! PhpToken::tokenize("<?php {$model}")[1]->is(T_STRING)) {
            $this->components->error(
                "[{$model}] can't be a model name: it is a PHP keyword or clashes with the generated classes."
            );

            return self::FAILURE;
        }

        $all = (bool) $this->option('all');
        $withFactory = $all || (bool) $this->option('factory');
        $withModel = $withFactory || $this->input->hasParameterOption('--model');

        $this->moduleDirectory = $paths->modules.DIRECTORY_SEPARATOR.$module;
        $isNewModule = ! $this->files->isDirectory($this->moduleDirectory);
        $this->placeholders = [
            '{{ module }}' => $module,
            '{{ model }}' => $model,
            '{{ modelVariable }}' => Str::camel($model),
            '{{ table }}' => Str::snake(Str::pluralStudly($model)),
            '{{ morphAlias }}' => Str::snake($model),
        ];

        $this->components->info(($isNewModule ? 'Creating' : 'Adding to')." module [{$module}].");

        $provider = "Infrastructure/Provider/{$module}ServiceProvider.php";
        $this->generate($provider, $withModel ? 'provider.model' : 'provider', overwrite: false);
        $this->generate('Makefile', 'Makefile');

        if ($withModel) {
            $this->generate("Domain/Model/{$model}.php", 'aggregate');
            $this->generate("Domain/Model/{$model}Id.php", 'id');
            $this->generate("Domain/Repository/{$model}Repository.php", 'repository');
            $this->generate(
                "Infrastructure/Persistence/{$model}Model.php",
                $withFactory ? 'eloquent-model.factory' : 'eloquent-model'
            );
            $this->generate("Infrastructure/Persistence/{$model}Mapper.php", 'mapper');
            $this->generate("Infrastructure/Persistence/Eloquent{$model}Repository.php", 'eloquent-repository');
        }

        if ($withFactory) {
            $this->generate("Infrastructure/Persistence/Factories/{$model}ModelFactory.php", 'factory');
        }

        if ($all || $this->option('migration')) {
            $this->generate($this->migrationPath(), 'migration');
        }

        if ($all || $this->option('controller')) {
            $this->generate("Infrastructure/Http/{$model}Controller.php", 'controller');
            $this->generate('Infrastructure/Http/routes.php', 'routes', overwrite: false);
        }

        if ($isNewModule) {
            $this->keepEmptyFolders();
        }

        $this->registerProvider(
            $paths->providersFile,
            "Modules\\{$module}\\Infrastructure\\Provider\\{$module}ServiceProvider"
        );
        $this->showManualWiring($module, $model, $provider, $withModel, $withFactory);

        return self::SUCCESS;
    }

    /**
     * Writes a file from its stub, unless the file exists and may not be overwritten.
     */
    private function generate(string $path, string $stub, bool $overwrite = true): void
    {
        $target = $this->moduleDirectory.DIRECTORY_SEPARATOR.$path;
        $exists = $this->files->exists($target);

        if ($exists && ! ($overwrite && $this->option('force'))) {
            $this->components->twoColumnDetail($this->display($target), '<fg=yellow;options=bold>EXISTS</>');

            return;
        }

        $contents = str_replace(
            array_keys($this->placeholders),
            $this->placeholders,
            $this->files->get(self::STUBS."/{$stub}.stub")
        );

        $this->files->ensureDirectoryExists(dirname($target));
        $this->files->put($target, $this->sortImports($contents));

        $gitkeep = dirname($target).DIRECTORY_SEPARATOR.'.gitkeep';

        if ($this->files->exists($gitkeep)) {
            $this->files->delete($gitkeep);
        }

        $this->components->twoColumnDetail(
            $this->display($target),
            $exists ? '<fg=yellow;options=bold>OVERWRITTEN</>' : '<fg=green;options=bold>CREATED</>'
        );
    }

    /**
     * The model's create-table migration: the module's existing one if there is one, else a new timestamped file.
     */
    private function migrationPath(): string
    {
        $table = $this->placeholders['{{ table }}'];
        $existing = $this->files->glob(
            $this->moduleDirectory."/Infrastructure/Persistence/Migrations/*_create_{$table}_table.php"
        ) ?: [];
        $file = $existing === [] ? now()
            ->format('Y_m_d_His')."_create_{$table}_table.php" : basename($existing[0]);

        return "Infrastructure/Persistence/Migrations/{$file}";
    }

    private function keepEmptyFolders(): void
    {
        foreach (self::LAYOUT as $folder) {
            $directory = $this->moduleDirectory.DIRECTORY_SEPARATOR.$folder;

            if (! $this->files->isDirectory($directory)) {
                $this->files->ensureDirectoryExists($directory);
                $this->files->put($directory.DIRECTORY_SEPARATOR.'.gitkeep', '');
            }
        }
    }

    /**
     * Lists the module's provider last in bootstrap/providers.php, unless it is there already.
     */
    private function registerProvider(string $providersFile, string $provider): void
    {
        $contents = $this->files->get($providersFile);

        if (str_contains($contents, $provider)) {
            return;
        }

        $closingBracket = strrpos($contents, '];');
        $hasImports = preg_match('/^use [^;\n]+;$/m', $contents, $firstImport, PREG_OFFSET_CAPTURE) === 1;

        if ($closingBracket === false || ! $hasImports) {
            $this->components->warn(
                "Register {$provider} in {$this->display(
                    $providersFile
                )} yourself: the file doesn't have the expected layout."
            );

            return;
        }

        $contents = substr_replace($contents, '    '.class_basename($provider)."::class,\n", $closingBracket, 0);
        $contents = substr_replace($contents, "use {$provider};\n", $firstImport[0][1], 0);

        $this->files->put($providersFile, $this->sortImports($contents));
        $this->components->twoColumnDetail($this->display($providersFile), '<fg=green;options=bold>REGISTERED</>');
    }

    /**
     * Existing files were left alone, so print the wiring that new pieces still need in them.
     */
    private function showManualWiring(
        string $module,
        string $model,
        string $provider,
        bool $withModel,
        bool $withFactory
    ): void {
        $lines = [];
        $providerCode = $this->files->get($this->moduleDirectory.DIRECTORY_SEPARATOR.$provider);
        $eloquentModel = $this->moduleDirectory."/Infrastructure/Persistence/{$model}Model.php";

        if ($withModel && ! str_contains($providerCode, "Eloquent{$model}Repository::class")) {
            $alias = Str::snake($model);
            $lines[] = "{$module}ServiceProvider, \$bindings: "
                ."{$model}Repository::class => Eloquent{$model}Repository::class,";
            $lines[] = "{$module}ServiceProvider, boot(): Relation::morphMap(['{$alias}' => {$model}Model::class]);";
        }

        if ($withFactory && ! str_contains($this->files->get($eloquentModel), 'UseFactory')) {
            $lines[] = "{$model}Model: #[UseFactory({$model}ModelFactory::class)] and `use HasFactory;`";
        }

        if ($lines !== []) {
            $this->components->warn(
                'Some files already existed and were left alone. Add this wiring to them yourself:'
            );
            $this->components->bulletList($lines);
        }
    }

    /**
     * Orders the import block the way Pint does: alphabetically, ignoring case, with namespace separators counting
     * as spaces. The stubs can't fix the order, because it depends on the names: Modules\Blog sorts before
     * Modules\Shared, Modules\Zoo after it.
     */
    private function sortImports(string $php): string
    {
        return preg_replace_callback('/^(?:use [^;\n]+;\n)+/m', static function (array $block): string {
            $imports = explode("\n", rtrim($block[0]));
            usort($imports, static fn (string $a, string $b): int => strcasecmp(
                str_replace('\\', ' ', substr($a, 4, -1)),
                str_replace('\\', ' ', substr($b, 4, -1)),
            ));

            return implode("\n", $imports)."\n";
        }, $php, 1) ?? $php;
    }

    private function display(string $path): string
    {
        return Str::after($path, $this->laravel->basePath().DIRECTORY_SEPARATOR);
    }
}
