<?php

declare(strict_types=1);

namespace Modules\Media\Tests\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Contract\ImageOwner;
use Modules\Media\Application\Contract\ImagePurpose;
use Modules\Media\Application\Contract\ImageUpload;
use Modules\Media\Infrastructure\Persistence\ImageModel;
use Modules\Media\Infrastructure\Persistence\MediaModel;
use Modules\Media\Infrastructure\Queue\PerformImageConversionsJob;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\UserId;
use RuntimeException;
use Spatie\MediaLibrary\Conversions\FileManipulator;
use Tests\TestCase;

final class SpatieImageLibraryTest extends TestCase
{
    use RefreshDatabase;

    private ImageLibrary $images;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->images = $this->app->make(ImageLibrary::class);
    }

    public function test_stores_the_original_as_pending_and_queues_the_thumbnails_after_commit(): void
    {
        Queue::fake();

        $stored = $this->app->make(TransactionManager::class)
            ->run(fn () => $this->images->store(
                $this->upload('holiday.jpg', 1200, 800),
                ImageOwner::user(UserId::generate()),
                ImagePurpose::PostPicture,
            ));

        $this->assertSame([1200, 800], [$stored->width, $stored->height]);
        $this->assertDatabaseHas(
            'images',
            ['id' => $stored->id->value, 'status' => 'pending', 'purpose' => 'post_picture']
        );

        $media = MediaModel::query()
            ->sole();
        $this->assertSame("{$stored->id->value}.jpg", $media->file_name, 'The uploader\'s file name must not be kept.');
        Storage::disk('public')
            ->assertExists("{$media->id}/{$media->file_name}");
        Queue::assertPushed(PerformImageConversionsJob::class);

        $view = $this->images->views([$stored->id])[$stored->id->value];
        $this->assertSame('pending', $view->status);
        $this->assertNull($view->thumbnails);
        $this->assertStringEndsWith("{$media->id}/{$stored->id->value}.jpg", $view->originalUrl);
    }

    public function test_generates_webp_thumbnails_and_becomes_ready(): void
    {
        // The sync queue runs the conversion job right after the commit
        $stored = $this->app->make(TransactionManager::class)
            ->run(fn () => $this->images->store(
                $this->upload('holiday.png', 2000, 1000),
                ImageOwner::user(UserId::generate()),
                ImagePurpose::PostPicture,
            ));

        $view = $this->images->views([$stored->id])[$stored->id->value];
        $this->assertSame('ready', $view->status);
        $this->assertNotNull($view->thumbnails);
        $this->assertStringEndsWith('-small.webp', $view->thumbnails->small);
        $this->assertStringEndsWith('-medium.webp', $view->thumbnails->medium);

        $media = MediaModel::query()
            ->sole();
        Storage::disk('public')
            ->assertExists("{$media->id}/conversions/{$stored->id->value}-small.webp");
        [$width, $height] = getimagesize(
            Storage::disk('public')
                ->path("{$media->id}/conversions/{$stored->id->value}-small.webp")
        ) ?: [
            0,
            0,
        ];
        $this->assertSame([480, 240], [$width, $height], 'Pictures keep their aspect ratio and fit in 480×480.');
    }

    public function test_avatars_get_square_thumbnails(): void
    {
        $stored = $this->app->make(TransactionManager::class)
            ->run(fn () => $this->images->store(
                $this->upload('me.jpg', 900, 600),
                ImageOwner::user(UserId::generate()),
                ImagePurpose::Avatar,
            ));

        $media = MediaModel::query()
            ->sole();
        [$width, $height] = getimagesize(
            Storage::disk('public')
                ->path("{$media->id}/conversions/{$stored->id->value}-small.webp")
        ) ?: [
            0,
            0,
        ];
        $this->assertSame([96, 96], [$width, $height]);
    }

    public function test_an_image_whose_processing_keeps_failing_ends_up_failed_and_can_be_retried(): void
    {
        $queue = Queue::fake();
        $stored = $this->app->make(TransactionManager::class)
            ->run(fn () => $this->images->store(
                $this->upload('broken.jpg', 800, 600),
                ImageOwner::user(UserId::generate()),
                ImagePurpose::PostPicture,
            ));

        $job = $queue->pushed(PerformImageConversionsJob::class)
            ->first();
        $this->assertInstanceOf(PerformImageConversionsJob::class, $job);
        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 60], $job->backoff());

        // What the queue does once the last attempt throws
        $job->failed(new RuntimeException('corrupt image data'));

        $view = $this->images->views([$stored->id])[$stored->id->value];
        $this->assertSame('failed', $view->status);
        $this->assertNull($view->thumbnails);
        $this->assertNotSame('', $view->originalUrl, 'Clients fall back to the original.');

        $this->assertSame(0, Artisan::call('images:retry-failed'));
        $this->assertStringContainsString('Queued 1 image(s)', Artisan::output());

        $this->assertDatabaseHas('images', ['id' => $stored->id->value, 'status' => 'pending']);
        Queue::assertPushed(PerformImageConversionsJob::class, 2);
    }

    public function test_a_successful_conversion_marks_the_image_ready(): void
    {
        $queue = Queue::fake();
        $stored = $this->app->make(TransactionManager::class)
            ->run(fn () => $this->images->store(
                $this->upload('ok.jpg', 800, 600),
                ImageOwner::user(UserId::generate()),
                ImagePurpose::PostPicture,
            ));

        $job = $queue->pushed(PerformImageConversionsJob::class)
            ->first();
        $this->assertInstanceOf(PerformImageConversionsJob::class, $job);
        $job->handle($this->app->make(FileManipulator::class));

        $this->assertDatabaseHas('images', ['id' => $stored->id->value, 'status' => 'ready']);
    }

    public function test_removal_deletes_files_and_rows_only_after_the_transaction_commits(): void
    {
        $owner = ImageOwner::user(UserId::generate());
        $stored = $this->app->make(TransactionManager::class)
            ->run(fn () => $this->images->store(
                $this->upload('bye.jpg', 800, 600),
                $owner,
                ImagePurpose::PostPicture,
            ));
        $media = MediaModel::query()
            ->sole();

        $this->app->make(TransactionManager::class)
            ->run(function () use ($owner, $media): void {
                $this->images->removeAllOf($owner);

                Storage::disk('public')
                    ->assertExists("{$media->id}/{$media->file_name}");
            });

        Storage::disk('public')
            ->assertMissing("{$media->id}/{$media->file_name}");
        Storage::disk('public')
            ->assertMissing("{$media->id}/conversions");
        $this->assertDatabaseMissing('images', ['id' => $stored->id->value]);
        $this->assertDatabaseCount('media', 0);
    }

    public function test_a_rolled_back_removal_keeps_everything(): void
    {
        // Real sync queue (not Queue::fake, which ignores afterCommit): the job would run right after a commit
        $owner = ImageOwner::user(UserId::generate());
        $this->app->make(TransactionManager::class)
            ->run(fn () => $this->images->store(
                $this->upload('stay.jpg', 800, 600),
                $owner,
                ImagePurpose::PostPicture,
            ));
        $media = MediaModel::query()
            ->sole();

        try {
            $this->app->make(TransactionManager::class)
                ->run(function () use ($owner): never {
                    $this->images->removeAllOf($owner);

                    throw new RuntimeException('the deletion failed');
                });
        } catch (RuntimeException) {
            // expected
        }

        Storage::disk('public')
            ->assertExists("{$media->id}/{$media->file_name}");
        $this->assertSame(1, ImageModel::query()->count());
    }

    /**
     * The fake's temporary file disappears with the fake, so the upload gets a copy that outlives it.
     */
    private function upload(string $name, int $width = 10, int $height = 10): ImageUpload
    {
        $file = UploadedFile::fake()
            ->image($name, $width, $height);
        $path = (string) tempnam(sys_get_temp_dir(), 'upload');
        copy($file->getRealPath(), $path);

        return new ImageUpload($path, $file->guessExtension() ?? 'img');
    }
}
