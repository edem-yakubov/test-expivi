<?php

declare(strict_types=1);

namespace Modules\Identity\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Media\Infrastructure\Persistence\MediaModel;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Tests\TestCase;

final class AvatarTest extends TestCase
{
    use RefreshDatabase;

    private UserModel $jane;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->jane = UserModel::factory()
            ->create();
        Sanctum::actingAs($this->jane);
    }

    public function test_uploading_an_avatar_shows_it_on_the_account_with_square_thumbnails(): void
    {
        $response = $this->upload(UploadedFile::fake()->image('me.jpg', 900, 600))
            ->assertOk()
            ->assertJsonPath('data.id', $this->jane->id)
            ->assertJsonPath('data.avatar.status', 'ready')
            ->assertJsonPath('data.avatar.width', 900);

        $this->assertStringEndsWith('-small.webp', (string) $response->json('data.avatar.thumbnails.small'));
        $this->getJson('/api/v1/me')
            ->assertJsonPath('data.avatar.id', $response->json('data.avatar.id'));
    }

    public function test_a_replaced_avatar_is_removed_with_its_files(): void
    {
        $first = (string) $this->upload(UploadedFile::fake()->image('first.jpg'))
            ->json('data.avatar.id');
        $firstMedia = MediaModel::query()
            ->where('model_id', $first)
            ->sole();

        $second = (string) $this->upload(UploadedFile::fake()->image('second.jpg'))
            ->json('data.avatar.id');

        $this->assertNotSame($first, $second);
        $this->assertDatabaseMissing('images', ['id' => $first]);
        $this->assertDatabaseHas('images', ['id' => $second]);
        Storage::disk('public')
            ->assertMissing("{$firstMedia->id}/{$firstMedia->file_name}");
    }

    public function test_removing_the_avatar(): void
    {
        $avatar = (string) $this->upload(UploadedFile::fake()->image('me.jpg'))
            ->json('data.avatar.id');

        $this->deleteJson('/api/v1/me/avatar')
            ->assertNoContent();

        $this->getJson('/api/v1/me')
            ->assertJsonPath('data.avatar', null);
        $this->assertDatabaseMissing('images', ['id' => $avatar]);
        $this->deleteJson('/api/v1/me/avatar')
            ->assertNoContent();
    }

    public function test_authors_show_their_avatar_next_to_their_posts_and_on_their_profile(): void
    {
        $avatar = (string) $this->upload(UploadedFile::fake()->image('me.jpg'))
            ->json('data.avatar.id');
        $post = PostModel::factory()
            ->create(['author_id' => $this->jane->id]);

        Sanctum::actingAs(UserModel::factory()->create());

        $this->getJson("/api/v1/posts/{$post->id}")
            ->assertJsonPath('data.author.avatar.id', $avatar);
        $this->getJson("/api/v1/users/{$this->jane->id}")
            ->assertJsonPath('data.avatar.id', $avatar);
    }

    public function test_rejects_files_that_are_not_accepted_images(): void
    {
        $this->upload(UploadedFile::fake()->createWithContent('me.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);

        $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/me/avatar', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);

        $this->assertDatabaseCount('images', 0);
    }

    public function test_requires_authentication(): void
    {
        $this->app->make('auth')
            ->forgetGuards();

        $this->withHeader('Authorization', 'Bearer invalid')
            ->deleteJson('/api/v1/me/avatar')
            ->assertUnauthorized();
    }

    /**
     * @return TestResponse<JsonResponse>
     */
    private function upload(UploadedFile $image): TestResponse
    {
        return $this->withHeader('Accept', 'application/json')
            ->post('/api/v1/me/avatar', ['image' => $image]);
    }
}
