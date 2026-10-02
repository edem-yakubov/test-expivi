<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Modules\Media\Application\Contract\ImagePurpose;
use Modules\Media\Infrastructure\Library\SpatieImageLibrary;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * An uploaded image. Owns exactly one Spatie media item: the original file, stored in the collection named after the
 * image's purpose, plus its thumbnails ("small" and "medium", WebP).
 *
 * @property string $id
 * @property string $owner_type
 * @property string $owner_id
 * @property string $purpose
 * @property string $status
 * @property int $width
 * @property int $height
 */
#[Table(name: 'images', keyType: 'string', incrementing: false)]
#[Unguarded]
final class ImageModel extends Model implements HasMedia
{
    use InteractsWithMedia;

    public function registerMediaCollections(): void
    {
        foreach (ImagePurpose::cases() as $purpose) {
            $this->addMediaCollection($purpose->value)
                ->singleFile()
                ->acceptsMimeTypes(SpatieImageLibrary::ACCEPTED_MIME_TYPES);
        }
    }

    /**
     * Thumbnails depend on the purpose: pictures keep their aspect ratio and are only ever scaled down; avatars are
     * cropped square. Both are WebP (smaller files) and re-encoded, which also drops EXIF metadata such as GPS.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        if ($media?->collection_name === ImagePurpose::Avatar->value) {
            $this->addMediaConversion('small')
                ->performOnCollections(ImagePurpose::Avatar->value)
                ->nonOptimized()
                ->fit(Fit::Crop, 96, 96)
                ->format('webp');
            $this->addMediaConversion('medium')
                ->performOnCollections(ImagePurpose::Avatar->value)
                ->nonOptimized()
                ->fit(Fit::Crop, 400, 400)
                ->format('webp');

            return;
        }

        $this->addMediaConversion('small')
            ->performOnCollections(ImagePurpose::PostPicture->value)
            ->nonOptimized()
            ->fit(Fit::Max, 480, 480)
            ->format('webp');
        $this->addMediaConversion('medium')
            ->performOnCollections(ImagePurpose::PostPicture->value)
            ->nonOptimized()
            ->fit(Fit::Max, 1280, 1280)
            ->format('webp');
    }
}
