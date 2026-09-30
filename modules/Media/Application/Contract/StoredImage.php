<?php

declare(strict_types=1);

namespace Modules\Media\Application\Contract;

use Modules\Shared\Domain\Model\ImageId;

final readonly class StoredImage
{
    public function __construct(
        public ImageId $id,
        public int $width,
        public int $height,
    ) {}
}
