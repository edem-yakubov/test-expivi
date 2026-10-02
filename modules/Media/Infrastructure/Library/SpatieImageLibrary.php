<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Library;

use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Http\UploadedFile;
use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Contract\ImageOwner;
use Modules\Media\Application\Contract\ImagePurpose;
use Modules\Media\Application\Contract\ImageView;
use Modules\Media\Application\Contract\StoredImage;
use Modules\Media\Application\Contract\ThumbnailUrls;
use Modules\Media\Application\Port\ThumbnailGenerator;
use Modules\Media\Domain\Model\ProcessingStatus;
use Modules\Media\Infrastructure\Persistence\ImageModel;
use Modules\Media\Infrastructure\Persistence\MediaModel;
use Modules\Media\Infrastructure\Queue\RemoveImagesJob;
use Modules\Shared\Domain\Model\ImageId;
use Spatie\MediaLibrary\Conversions\FileManipulator;

/**
 * ImageLibrary on top of Spatie Media Library. Files go to the disk named by MEDIA_DISK (local "public" disk by
 * default, "s3" for S3 or any S3-compatible store), so switching storage is configuration only.
 */
final readonly class SpatieImageLibrary implements ImageLibrary, ThumbnailGenerator
{
    public const ACCEPTED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public function __construct(
        private Dispatcher $bus,
        private FileManipulator $fileManipulator,
    ) {}

    public function store(UploadedFile $file, ImageOwner $owner, ImagePurpose $purpose): StoredImage
    {
        $id = ImageId::generate();
        $dimensions = getimagesize($file->getRealPath()) ?: [0, 0];

        $image = ImageModel::query()
            ->create([
                'id' => $id->value,
                'owner_type' => $owner->type,
                'owner_id' => $owner->id,
                'purpose' => $purpose->value,
                'status' => ProcessingStatus::Pending->value,
                'width' => $dimensions[0],
                'height' => $dimensions[1],
            ]);

        // The stored name never contains the uploader's file name
        $image->addMedia($file)
            ->usingFileName($id->value.'.'.($file->guessExtension() ?? 'img'))
            ->toMediaCollection($purpose->value);

        return new StoredImage($id, $dimensions[0], $dimensions[1]);
    }

    public function views(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $images = ImageModel::query()
            ->with('media')
            ->whereKey(array_map(fn (ImageId $id): string => $id->value, $ids))
            ->get();

        $views = [];

        foreach ($images as $image) {
            $media = $image->media->first();

            if (! $media instanceof MediaModel) {
                continue;
            }

            $status = ProcessingStatus::from($image->status);

            $views[$image->id] = new ImageView(
                id: $image->id,
                status: $status->value,
                width: $image->width,
                height: $image->height,
                originalUrl: $media->getUrl(),
                thumbnails: $status === ProcessingStatus::Ready
                    ? new ThumbnailUrls($media->getUrl('small'), $media->getUrl('medium'))
                    : null,
            );
        }

        return $views;
    }

    public function removeAllOf(ImageOwner $owner): void
    {
        $this->bus->dispatch(RemoveImagesJob::ofOwner($owner->type, $owner->id)->afterCommit());
    }

    public function remove(ImageId $id): void
    {
        $this->bus->dispatch(RemoveImagesJob::image($id->value)->afterCommit());
    }

    public function regenerate(ImageId $id): void
    {
        $media = MediaModel::query()
            ->where('model_type', 'image')
            ->where('model_id', $id->value)
            ->first();

        if ($media instanceof MediaModel) {
            $this->fileManipulator->createDerivedFiles($media);
        }
    }
}
