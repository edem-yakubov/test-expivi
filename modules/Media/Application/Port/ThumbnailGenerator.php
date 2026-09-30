<?php

declare(strict_types=1);

namespace Modules\Media\Application\Port;

use Modules\Shared\Domain\Model\ImageId;

interface ThumbnailGenerator
{
    /**
     * Queues thumbnail generation for the image again (after the surrounding transaction commits).
     */
    public function regenerate(ImageId $id): void;
}
