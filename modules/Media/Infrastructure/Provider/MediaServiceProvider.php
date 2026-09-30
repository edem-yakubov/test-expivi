<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Provider;

use Illuminate\Database\Eloquent\Relations\Relation;
use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Port\ThumbnailGenerator;
use Modules\Media\Domain\Repository\ImageRepository;
use Modules\Media\Infrastructure\Console\PruneOrphanImagesCommand;
use Modules\Media\Infrastructure\Console\RetryFailedImagesCommand;
use Modules\Media\Infrastructure\Library\SpatieImageLibrary;
use Modules\Media\Infrastructure\Persistence\EloquentImageRepository;
use Modules\Media\Infrastructure\Persistence\ImageModel;
use Modules\Shared\Infrastructure\Provider\ModuleServiceProvider;

final class MediaServiceProvider extends ModuleServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ImageLibrary::class => SpatieImageLibrary::class,
        ThumbnailGenerator::class => SpatieImageLibrary::class,
        ImageRepository::class => EloquentImageRepository::class,
    ];

    public function boot(): void
    {
        parent::boot();

        Relation::morphMap(['image' => ImageModel::class]);

        if ($this->app->runningInConsole()) {
            $this->commands([RetryFailedImagesCommand::class, PruneOrphanImagesCommand::class]);
        }
    }
}
