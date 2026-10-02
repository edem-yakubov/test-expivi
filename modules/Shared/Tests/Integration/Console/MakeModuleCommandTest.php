<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Integration\Console;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Modules\Shared\Infrastructure\Console\ModulePaths;
use PhpToken;
use Tests\TestCase;

final class MakeModuleCommandTest extends TestCase
{
    private Filesystem $files;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        // A scratch modules directory and providers file, so the real project is never touched
        $this->files = new Filesystem;
        $this->root = sys_get_temp_dir().'/make-module-'.bin2hex(random_bytes(6));
        $this->files->ensureDirectoryExists($this->root.'/modules');
        $this->files->put($this->root.'/providers.php', <<<'PHP'
            <?php

            use App\Providers\AppServiceProvider;
            use Modules\Comment\Infrastructure\Provider\CommentServiceProvider;
            use Modules\Shared\Infrastructure\Provider\SharedServiceProvider;

            return [
                AppServiceProvider::class,

                // Modules
                SharedServiceProvider::class,
                CommentServiceProvider::class,
            ];

            PHP);
        $this->app->instance(ModulePaths::class, new ModulePaths($this->root.'/modules', $this->root.'/providers.php'));

        $this->travelTo(Carbon::create(2026, 10, 2, 12));
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_creates_the_module_layout_and_registers_its_provider_last(): void
    {
        $this->assertSame(0, Artisan::call('make:module', ['name' => 'blog']));

        $this->assertStringContainsString(
            'final class BlogServiceProvider extends ModuleServiceProvider',
            $this->read('Blog/Infrastructure/Provider/BlogServiceProvider.php')
        );
        $this->assertFileExists($this->path('Blog/Domain/Model/.gitkeep'));
        $this->assertFileExists($this->path('Blog/Tests/Feature/.gitkeep'));

        // make only accepts tab-indented recipes
        $this->assertStringContainsString(
            "\n\t@\$(MAKE) --no-print-directory -C \"\$(ROOT)\" \$@ MODULE=\$(MODULE)\n",
            $this->read('Blog/Makefile')
        );

        $providers = require $this->root.'/providers.php';
        $this->assertIsArray($providers);
        $this->assertSame(
            'Modules\Blog\Infrastructure\Provider\BlogServiceProvider',
            $providers[array_key_last($providers)]
        );

        $providersFile = $this->files->get($this->root.'/providers.php');
        $this->assertLessThan(
            strpos($providersFile, 'use Modules\Comment\\'),
            strpos($providersFile, 'use Modules\Blog\\')
        );
    }

    public function test_all_options_scaffold_a_model_with_its_persistence_migration_factory_and_controller(): void
    {
        $this->assertSame(
            0,
            Artisan::call('make:module', ['name' => 'Blog', '--model' => 'BlogPost', '--all' => true])
        );

        foreach ([
            'Domain/Model/BlogPost.php',
            'Domain/Model/BlogPostId.php',
            'Domain/Repository/BlogPostRepository.php',
            'Infrastructure/Persistence/BlogPostModel.php',
            'Infrastructure/Persistence/BlogPostMapper.php',
            'Infrastructure/Persistence/EloquentBlogPostRepository.php',
            'Infrastructure/Persistence/Factories/BlogPostModelFactory.php',
            'Infrastructure/Persistence/Migrations/2026_10_02_120000_create_blog_posts_table.php',
            'Infrastructure/Http/BlogPostController.php',
            'Infrastructure/Http/routes.php',
        ] as $file) {
            $this->assertFileExists($this->path("Blog/{$file}"));
        }

        $provider = $this->read('Blog/Infrastructure/Provider/BlogServiceProvider.php');
        $this->assertStringContainsString('BlogPostRepository::class => EloquentBlogPostRepository::class,', $provider);
        $this->assertStringContainsString("Relation::morphMap(['blog_post' => BlogPostModel::class]);", $provider);

        $model = $this->read('Blog/Infrastructure/Persistence/BlogPostModel.php');
        $this->assertStringContainsString(
            "#[Table(name: 'blog_posts', keyType: 'string', incrementing: false)]",
            $model
        );
        $this->assertStringContainsString('#[UseFactory(BlogPostModelFactory::class)]', $model);
        $this->assertStringContainsString(
            "Schema::create('blog_posts'",
            $this->read('Blog/Infrastructure/Persistence/Migrations/2026_10_02_120000_create_blog_posts_table.php')
        );

        // Folders that received files lose their .gitkeep; empty ones keep it
        $this->assertFileDoesNotExist($this->path('Blog/Domain/Model/.gitkeep'));
        $this->assertFileExists($this->path('Blog/Domain/Event/.gitkeep'));

        foreach ($this->files->allFiles($this->path('Blog')) as $file) {
            if ($file->getExtension() === 'php') {
                PhpToken::tokenize($file->getContents(), TOKEN_PARSE); // throws a ParseError on invalid PHP
            }
        }
    }

    public function test_imports_are_ordered_as_pint_expects_whatever_the_module_name(): void
    {
        Artisan::call('make:module', ['name' => 'Zoo', '--model' => 'Animal']);

        $provider = $this->read('Zoo/Infrastructure/Provider/ZooServiceProvider.php');
        $this->assertLessThan(strpos($provider, 'use Modules\Zoo\\'), strpos($provider, 'use Modules\Shared\\'));
    }

    public function test_keeps_existing_files_unless_forced_and_never_overwrites_the_provider(): void
    {
        Artisan::call('make:module', ['name' => 'Blog', '--model' => 'Article']);
        $this->files->append($this->path('Blog/Domain/Model/Article.php'), "// edited\n");
        $this->files->append($this->path('Blog/Infrastructure/Provider/BlogServiceProvider.php'), "// edited\n");

        Artisan::call('make:module', ['name' => 'Blog', '--model' => 'Article']);
        $this->assertStringContainsString('EXISTS', Artisan::output());
        $this->assertStringEndsWith("// edited\n", $this->read('Blog/Domain/Model/Article.php'));

        Artisan::call('make:module', ['name' => 'Blog', '--model' => 'Article', '--force' => true]);
        $this->assertStringNotContainsString('// edited', $this->read('Blog/Domain/Model/Article.php'));
        $this->assertStringEndsWith("// edited\n", $this->read('Blog/Infrastructure/Provider/BlogServiceProvider.php'));
        $this->assertSame(
            1,
            substr_count($this->files->get($this->root.'/providers.php'), 'BlogServiceProvider::class')
        );
    }

    public function test_prints_the_wiring_that_existing_files_need_instead_of_patching_them(): void
    {
        Artisan::call('make:module', ['name' => 'Blog', '--model' => 'Article']);
        $provider = $this->read('Blog/Infrastructure/Provider/BlogServiceProvider.php');

        Artisan::call('make:module', ['name' => 'Blog', '--model' => 'Comment']);
        $this->assertStringContainsString('EloquentCommentRepository::class', Artisan::output());
        $this->assertFileExists($this->path('Blog/Domain/Model/Comment.php'));
        $this->assertSame($provider, $this->read('Blog/Infrastructure/Provider/BlogServiceProvider.php'));

        Artisan::call('make:module', ['name' => 'Blog', '--model' => 'Article', '--factory' => true]);
        $this->assertStringContainsString('UseFactory(ArticleModelFactory::class)', Artisan::output());
        $this->assertFileExists($this->path('Blog/Infrastructure/Persistence/Factories/ArticleModelFactory.php'));
    }

    public function test_rejects_names_that_are_not_valid_class_names(): void
    {
        $this->assertSame(1, Artisan::call('make:module', ['name' => '9lives']));
        $this->assertSame(1, Artisan::call('make:module', ['name' => 'Blog', '--model' => 'List']));
        $this->assertSame([], $this->files->directories($this->root.'/modules'));
    }

    private function path(string $relative): string
    {
        return $this->root.'/modules/'.$relative;
    }

    private function read(string $relative): string
    {
        return $this->files->get($this->path($relative));
    }
}
