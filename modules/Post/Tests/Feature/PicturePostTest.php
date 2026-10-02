<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Media\Infrastructure\Persistence\MediaModel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class PicturePostTest extends TestCase
{
    use RefreshDatabase;

    private UserModel $author;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->author = UserModel::factory()
            ->create();
        Sanctum::actingAs($this->author);
    }

    public function test_a_new_picture_post_is_pending_until_its_thumbnails_exist(): void
    {
        Queue::fake();

        $this->publish([
            'type' => 'picture',
            'text' => 'Sunset',
            'image' => UploadedFile::fake()
                ->image('sunset.jpg', 1600, 900),
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'picture')
            ->assertJsonPath('data.text', 'Sunset')
            ->assertJsonPath('data.picture.status', 'pending')
            ->assertJsonPath('data.picture.width', 1600)
            ->assertJsonPath('data.picture.height', 900)
            ->assertJsonPath('data.picture.thumbnails', null);
    }

    public function test_the_post_shows_thumbnails_once_processing_is_done(): void
    {
        // The sync queue processes the image right after the commit, before the response is built
        $response = $this->publish([
            'type' => 'picture',
            'image' => UploadedFile::fake()
                ->image('sunset.png', 1600, 900),
        ])
            ->assertCreated()
            ->assertJsonPath('data.text', null)
            ->assertJsonPath('data.picture.status', 'ready');

        $this->assertStringEndsWith('-small.webp', (string) $response->json('data.picture.thumbnails.small'));
        $this->assertStringEndsWith('-medium.webp', (string) $response->json('data.picture.thumbnails.medium'));
    }

    /**
     * @return array<string, array{\Closure(): array<string, mixed>, string}>
     */
    public static function invalidUploads(): array
    {
        return [
            'no image' => [fn () => ['type' => 'picture'], 'image'],
            'gif' => [fn () => ['type' => 'picture', 'image' => UploadedFile::fake()->image('anim.gif')], 'image'],
            'svg' => [
                fn () => [
                    'type' => 'picture',
                    'image' => UploadedFile::fake()
                        ->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
                ],
                'image',
            ],
            'text renamed to jpg' => [
                fn () => [
                    'type' => 'picture',
                    'image' => UploadedFile::fake()
                        ->createWithContent('photo.jpg', 'not an image'),
                ],
                'image',
            ],
            'larger than 5 MB' => [
                fn () => ['type' => 'picture', 'image' => UploadedFile::fake()->image('big.jpg')->size(5 * 1024 + 1)],
                'image',
            ],
            'wider than 8192 pixels' => [
                fn () => ['type' => 'picture', 'image' => UploadedFile::fake()->image('wide.png', 8193, 10)],
                'image',
            ],
            'image on a text post' => [
                fn () => ['type' => 'text', 'text' => 'Hi', 'image' => UploadedFile::fake()->image('a.jpg')],
                'image',
            ],
        ];
    }

    /**
     * @param  \Closure(): array<string, mixed>  $payload
     */
    #[DataProvider('invalidUploads')]
    public function test_rejects_invalid_uploads(\Closure $payload, string $field): void
    {
        $this->publish($payload())
            ->assertUnprocessable()
            ->assertJsonPath('type', '/problems/validation-failed')
            ->assertJsonValidationErrors([$field]);

        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('images', 0);
    }

    public function test_deleting_a_picture_post_removes_its_image_and_files_after_the_commit(): void
    {
        $postId = (string) $this->publish([
            'type' => 'picture',
            'image' => UploadedFile::fake()
                ->image('bye.jpg', 800, 600),
        ])
            ->json('data.id');
        $media = MediaModel::query()
            ->sole();
        Storage::disk('public')
            ->assertExists("{$media->id}/{$media->file_name}");

        $this->deleteJson("/api/v1/posts/{$postId}")
            ->assertNoContent();

        $this->assertDatabaseMissing('posts', ['id' => $postId]);
        $this->assertDatabaseCount('post_pictures', 0);
        $this->assertDatabaseCount('images', 0);
        $this->assertDatabaseCount('media', 0);
        Storage::disk('public')
            ->assertMissing("{$media->id}/{$media->file_name}");
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return TestResponse<JsonResponse>
     */
    private function publish(array $payload): TestResponse
    {
        // Multipart, as a client uploading a file sends it
        return $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/posts', $payload);
    }
}
