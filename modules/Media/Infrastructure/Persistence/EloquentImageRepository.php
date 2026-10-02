<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Persistence;

use Modules\Media\Domain\Model\Image;
use Modules\Media\Domain\Model\ProcessingStatus;
use Modules\Media\Domain\Repository\ImageRepository;
use Modules\Shared\Domain\Model\ImageId;

/**
 * Persists the processing lifecycle. Images are created by SpatieImageLibrary together with their file; the
 * aggregate only ever changes its status.
 */
final readonly class EloquentImageRepository implements ImageRepository
{
    public function byId(ImageId $id): ?Image
    {
        $model = ImageModel::query()
            ->find($id->value);

        return $model === null ? null : $this->toDomain($model);
    }

    public function failed(): array
    {
        return array_values(ImageModel::query()
            ->where('status', ProcessingStatus::Failed->value)
            ->get()
            ->map(fn (ImageModel $model): Image => $this->toDomain($model))
            ->all());
    }

    public function save(Image $image): void
    {
        ImageModel::query()
            ->whereKey($image->id->value)
            ->update(['status' => $image->status()->value]);
    }

    private function toDomain(ImageModel $model): Image
    {
        return Image::reconstitute(ImageId::fromString($model->id), ProcessingStatus::from($model->status));
    }
}
