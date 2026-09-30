<?php

declare(strict_types=1);

namespace Modules\Media\Application\Command;

use Modules\Media\Application\Port\ThumbnailGenerator;
use Modules\Media\Domain\Repository\ImageRepository;
use Modules\Shared\Application\Port\TransactionManager;

final readonly class RetryFailedImagesHandler
{
    public function __construct(
        private ImageRepository $images,
        private ThumbnailGenerator $thumbnails,
        private TransactionManager $transactions,
    ) {}

    /**
     * Puts every failed image back to pending and queues its thumbnails again.
     *
     * @return int the number of images retried
     */
    public function handle(): int
    {
        return $this->transactions->run(function (): int {
            $failed = $this->images->failed();

            foreach ($failed as $image) {
                $image->retry();
                $this->images->save($image);
                $this->thumbnails->regenerate($image->id);
            }

            return count($failed);
        });
    }
}
