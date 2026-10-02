<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Queue;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\Log;
use Modules\Media\Application\Command\RecordProcessingResultHandler;
use Modules\Shared\Domain\Model\ImageId;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;
use Throwable;

/**
 * Spatie's thumbnail job plus the image's processing status: ready when all thumbnails exist, failed once the
 * retries are used up. The post stays visible with its original image either way.
 */
final class PerformImageConversionsJob extends PerformConversionsJob
{
    public int $tries = 3;

    /**
     * Seconds to wait before the second and third attempt.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(FileManipulator $fileManipulator): bool
    {
        parent::handle($fileManipulator);

        Container::getInstance()
            ->make(RecordProcessingResultHandler::class)
            ->succeeded($this->imageId());

        return true;
    }

    public function failed(Throwable $exception): void
    {
        Container::getInstance()
            ->make(RecordProcessingResultHandler::class)
            ->failed($this->imageId());

        Log::warning('Image processing failed after all retries.', [
            'image_id' => $this->imageId()->value,
            'exception' => $exception->getMessage(),
        ]);
    }

    private function imageId(): ImageId
    {
        return ImageId::fromString((string) $this->media->getAttribute('model_id'));
    }
}
