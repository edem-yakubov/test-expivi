<?php

declare(strict_types=1);

namespace Modules\Media\Application\Command;

use Modules\Media\Domain\Repository\ImageRepository;
use Modules\Shared\Domain\Model\ImageId;

/**
 * Called by the thumbnail job when it finishes or finally gives up. An image deleted in the meantime is ignored.
 */
final readonly class RecordProcessingResultHandler
{
    public function __construct(private ImageRepository $images) {}

    public function succeeded(ImageId $id): void
    {
        $image = $this->images->byId($id);

        if ($image !== null) {
            $image->markProcessed();
            $this->images->save($image);
        }
    }

    public function failed(ImageId $id): void
    {
        $image = $this->images->byId($id);

        if ($image !== null) {
            $image->markFailed();
            $this->images->save($image);
        }
    }
}
