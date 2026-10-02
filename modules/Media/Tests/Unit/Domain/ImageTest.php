<?php

declare(strict_types=1);

namespace Modules\Media\Tests\Unit\Domain;

use Modules\Media\Domain\Exception\ImageIsNotFailed;
use Modules\Media\Domain\Model\Image;
use Modules\Media\Domain\Model\ProcessingStatus;
use Modules\Shared\Domain\Model\ImageId;
use PHPUnit\Framework\TestCase;

final class ImageTest extends TestCase
{
    public function test_a_pending_image_becomes_ready_when_processed(): void
    {
        $image = $this->image(ProcessingStatus::Pending);

        $image->markProcessed();

        $this->assertSame(ProcessingStatus::Ready, $image->status());
    }

    public function test_a_pending_image_becomes_failed_when_processing_gives_up(): void
    {
        $image = $this->image(ProcessingStatus::Pending);

        $image->markFailed();

        $this->assertSame(ProcessingStatus::Failed, $image->status());
    }

    public function test_a_ready_image_stays_ready_on_a_late_failure(): void
    {
        $image = $this->image(ProcessingStatus::Ready);

        $image->markFailed();

        $this->assertSame(ProcessingStatus::Ready, $image->status());
    }

    public function test_a_failed_image_can_be_retried(): void
    {
        $image = $this->image(ProcessingStatus::Failed);

        $image->retry();

        $this->assertSame(ProcessingStatus::Pending, $image->status());
    }

    public function test_only_failed_images_can_be_retried(): void
    {
        $this->expectException(ImageIsNotFailed::class);

        $this->image(ProcessingStatus::Ready)
            ->retry();
    }

    private function image(ProcessingStatus $status): Image
    {
        return Image::reconstitute(ImageId::generate(), $status);
    }
}
