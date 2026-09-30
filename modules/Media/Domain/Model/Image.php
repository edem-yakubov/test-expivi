<?php

declare(strict_types=1);

namespace Modules\Media\Domain\Model;

use Modules\Media\Domain\Exception\ImageIsNotFailed;
use Modules\Shared\Domain\Model\AggregateRoot;
use Modules\Shared\Domain\Model\ImageId;

/**
 * An uploaded image and the lifecycle of its thumbnail processing: pending → ready | failed, and failed → pending
 * when an operator retries it.
 */
final class Image extends AggregateRoot
{
    private function __construct(
        public readonly ImageId $id,
        private ProcessingStatus $status,
    ) {}

    public static function reconstitute(ImageId $id, ProcessingStatus $status): self
    {
        return new self($id, $status);
    }

    public function status(): ProcessingStatus
    {
        return $this->status;
    }

    /**
     * All thumbnails exist. Also applies to a failed image whose retry succeeded.
     */
    public function markProcessed(): void
    {
        $this->status = ProcessingStatus::Ready;
    }

    /**
     * Processing gave up after its retries. An image that is already ready stays ready: its thumbnails exist.
     */
    public function markFailed(): void
    {
        if ($this->status !== ProcessingStatus::Ready) {
            $this->status = ProcessingStatus::Failed;
        }
    }

    /**
     * @throws ImageIsNotFailed
     */
    public function retry(): void
    {
        if ($this->status !== ProcessingStatus::Failed) {
            throw ImageIsNotFailed::create();
        }

        $this->status = ProcessingStatus::Pending;
    }
}
