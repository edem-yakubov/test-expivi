<?php

declare(strict_types=1);

namespace Modules\Media\Tests\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Contract\ImageOwner;
use Modules\Media\Application\Contract\ImagePurpose;
use Modules\Media\Application\Contract\ImageUpload;
use Modules\Media\Infrastructure\Persistence\ImageModel;
use Modules\Shared\Domain\Model\UserId;
use Tests\TestCase;

final class PruneOrphanImagesCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Queue::fake();
    }

    public function test_removes_old_unreferenced_images_and_keeps_referenced_or_fresh_ones(): void
    {
        $jane = UserModel::factory()
            ->create();
        Sanctum::actingAs($jane);
        $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/posts', ['type' => 'picture', 'image' => UploadedFile::fake()->image('used.jpg')])
            ->assertCreated();
        $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/me/avatar', ['image' => UploadedFile::fake()->image('me.jpg')]);
        $orphan = $this->storeUnreferencedImage();
        $fresh = $this->storeUnreferencedImage();
        ImageModel::query()
            ->whereKey([$orphan, ...ImageModel::query()->whereKeyNot([$fresh])->pluck('id')])
            ->update(['created_at' => now()->subHours(2)]);

        $this->assertSame(0, Artisan::call('images:prune-orphans'));

        $this->assertStringContainsString('Removed 1 unreferenced image(s)', Artisan::output());
        $this->assertDatabaseMissing('images', ['id' => $orphan]);
        $this->assertDatabaseHas('images', ['id' => $fresh]);
        $this->assertSame(3, ImageModel::query()->count(), 'The picture, the avatar and the fresh upload stay.');
    }

    public function test_deletes_folders_without_a_media_row_and_supports_a_dry_run(): void
    {
        $this->storeUnreferencedImage();
        $stray = (string) Str::uuid7();
        Storage::disk('public')
            ->put("{$stray}/lost.jpg", 'bytes');
        Storage::disk('public')
            ->put('not-a-media-folder/keep.txt', 'bytes');

        Artisan::call('images:prune-orphans', ['--dry-run' => true]);
        $this->assertStringContainsString(
            'Would remove 0 unreferenced image(s) and 1 stray media folder(s).',
            Artisan::output()
        );
        Storage::disk('public')
            ->assertExists("{$stray}/lost.jpg");

        Artisan::call('images:prune-orphans');
        Storage::disk('public')
            ->assertMissing("{$stray}/lost.jpg");
        Storage::disk('public')
            ->assertExists('not-a-media-folder/keep.txt');
        $this->assertSame(
            1,
            ImageModel::query()
                ->count(),
            'A fresh unreferenced upload is still within its grace period.'
        );
    }

    private function storeUnreferencedImage(): string
    {
        $image = $this->app->make(ImageLibrary::class)
            ->store(
                $this->upload('orphan.jpg'),
                ImageOwner::user(UserId::generate()),
                ImagePurpose::PostPicture,
            );

        return $image->id->value;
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
