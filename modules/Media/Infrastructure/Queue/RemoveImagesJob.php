<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Queue;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Media\Infrastructure\Persistence\ImageModel;
use Spatie\MediaLibrary\MediaCollections\Filesystem;

/**
 * Removes images and their files after the change that orphaned them has committed.
 *
 * Files are deleted before the rows: if storage fails, the job throws and is retried with the rows still in place.
 * The database never points to a missing file; at worst, storage briefly holds files of deleted images.
 */
final class RemoveImagesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    private function __construct(
        public readonly ?string $ownerType,
        public readonly ?string $ownerId,
        public readonly ?string $imageId,
    ) {}

    public static function ofOwner(string $ownerType, string $ownerId): self
    {
        return new self($ownerType, $ownerId, null);
    }

    public static function image(string $imageId): self
    {
        return new self(null, null, $imageId);
    }

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function handle(Filesystem $files): void
    {
        $query = ImageModel::query()
            ->with('media');

        if ($this->imageId !== null) {
            $query->whereKey($this->imageId);
        } else {
            $query->where('owner_type', $this->ownerType)
                ->where('owner_id', $this->ownerId);
        }

        foreach ($query->get() as $image) {
            foreach ($image->media as $media) {
                $files->removeAllFiles($media);
            }

            $image->delete();
        }
    }
}
