<?php

declare(strict_types=1);

namespace Modules\Media\Domain\Repository;

use Modules\Media\Domain\Model\Image;
use Modules\Shared\Domain\Model\ImageId;

interface ImageRepository
{
    public function byId(ImageId $id): ?Image;

    /**
     * @return list<Image>
     */
    public function failed(): array;

    public function save(Image $image): void;
}
