<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Console;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Query\Builder;
use Illuminate\Filesystem\FilesystemManager;
use Modules\Media\Infrastructure\Persistence\ImageModel;
use Modules\Media\Infrastructure\Persistence\MediaModel;
use Modules\Media\Infrastructure\Queue\RemoveImagesJob;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Throwable;

/**
 * Reconciles storage with the database, the safety net behind the after-commit removal jobs:
 *
 * 1. Images nothing refers to (no picture post, no avatar) and older than the grace period: removed, files first.
 *    The grace period matters because a picture is uploaded just before its post is saved.
 * 2. Folders on the media disk (Spatie stores each media item under its id) with no media row behind them, e.g.
 *    after a crash between writing a file and committing: deleted.
 *
 * Reads the Post and Identity modules' tables, read-only, to know what is still referenced.
 */
final class PruneOrphanImagesCommand extends Command
{
    private const UUID = '/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i';

    protected $signature = 'images:prune-orphans
        {--grace=60 : Minutes an unreferenced image is left alone (it may be about to be attached)}
        {--dry-run : Only report what would be removed}';

    protected $description = 'Remove unreferenced images and stray media files';

    public function handle(Filesystem $mediaFiles, FilesystemManager $filesystems, Repository $config): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()
            ->subMinutes((int) $this->option('grace'));

        $orphanImages = ImageModel::query()
            ->where('created_at', '<', $cutoff)
            ->whereNotExists(
                fn (Builder $query) => $query->selectRaw('1')
                    ->from(
                        'post_pictures'
                    )
                    ->whereColumn('post_pictures.image_id', 'images.id')
            )
            ->whereNotExists(
                fn (Builder $query) => $query->selectRaw('1')
                    ->from(
                        'users'
                    )
                    ->whereColumn('users.avatar_image_id', 'images.id')
            )
            ->pluck('id');

        $removedImages = 0;

        foreach ($orphanImages as $imageId) {
            try {
                if (! $dryRun) {
                    // Run the removal right here (files first, then rows) rather than queueing it
                    RemoveImagesJob::image((string) $imageId)
                        ->handle($mediaFiles);
                }

                $removedImages++;
            } catch (Throwable $exception) {
                $this->components->warn("Could not remove image {$imageId}: {$exception->getMessage()}");
            }
        }

        $disk = $filesystems->disk((string) $config->get('media-library.disk_name'));
        $folders = array_values(
            array_filter($disk->directories(), fn (string $folder): bool => preg_match(self::UUID, $folder) === 1)
        );
        $known = MediaModel::query()
            ->whereKey($folders)
            ->pluck('id')
            ->map(fn (mixed $id): string => (string) $id)
            ->all();
        $strayFolders = array_values(array_diff($folders, $known));

        if (! $dryRun) {
            foreach ($strayFolders as $folder) {
                $disk->deleteDirectory($folder);
            }
        }

        $this->components->info(sprintf(
            '%s %d unreferenced image(s) and %d stray media folder(s).',
            $dryRun ? 'Would remove' : 'Removed',
            $removedImages,
            count($strayFolders),
        ));

        return self::SUCCESS;
    }
}
