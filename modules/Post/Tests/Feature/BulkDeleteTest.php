<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Media\Infrastructure\Persistence\MediaModel;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Modules\Shared\Domain\Model\PostId;
use Tests\TestCase;

final class BulkDeleteTest extends TestCase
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

    public function test_deletes_own_posts_and_reports_the_others_per_id(): void
    {
        $text = PostModel::factory()
            ->create(['author_id' => $this->jane->id]);
        $video = PostModel::factory()
            ->video()
            ->create(['author_id' => $this->jane->id]);
        $someoneElses = PostModel::factory()
            ->create(['author_id' => UserModel::factory()->create()->id]);
        $unknown = PostId::generate()->value;

        $this->postJson('/api/v1/posts/bulk-delete', ['ids' => [$text->id, $someoneElses->id, $video->id, $unknown]])
            ->assertOk()
            ->assertExactJson(['data' => [
                'deleted' => [$text->id, $video->id],
                'failed' => [
                    ['id' => $someoneElses->id, 'reason' => 'forbidden'],
                    ['id' => $unknown, 'reason' => 'not_found'],
                ],
            ]]);

        $this->assertDatabaseMissing('posts', ['id' => $text->id]);
        $this->assertDatabaseMissing('posts', ['id' => $video->id]);
        $this->assertDatabaseCount('post_videos', 0);
        $this->assertDatabaseHas('posts', ['id' => $someoneElses->id]);
    }

    public function test_picture_files_are_removed_after_the_commit(): void
    {
        $ids = [];
        foreach (range(1, 2) as $i) {
            $ids[] = (string) $this->withHeader('Accept', 'application/json')
                ->post('/api/v1/posts', ['type' => 'picture', 'image' => UploadedFile::fake()->image("p{$i}.jpg")])
                ->json('data.id');
        }
        $files = MediaModel::query()
            ->get()
            ->map(fn (MediaModel $media): string => "{$media->id}/{$media->file_name}")
            ->all();

        $this->postJson('/api/v1/posts/bulk-delete', ['ids' => $ids])
            ->assertOk()
            ->assertJsonPath('data.deleted', $ids);

        $this->assertDatabaseCount('images', 0);
        $this->assertDatabaseCount('media', 0);
        foreach ($files as $file) {
            Storage::disk('public')
                ->assertMissing($file);
        }
    }

    public function test_likes_and_comments_go_with_the_posts(): void
    {
        $post = PostModel::factory()
            ->create(['author_id' => $this->jane->id]);
        $this->putJson("/api/v1/posts/{$post->id}/like");
        $this->postJson("/api/v1/posts/{$post->id}/comments", ['text' => 'bye']);

        $this->postJson('/api/v1/posts/bulk-delete', ['ids' => [$post->id]])
            ->assertOk();

        $this->assertDatabaseCount('likes', 0);
        $this->assertDatabaseCount('comments', 0);
    }

    public function test_rejects_invalid_id_lists(): void
    {
        $id = PostId::generate()->value;

        $this->postJson('/api/v1/posts/bulk-delete', ['ids' => []])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ids']);
        $this->postJson('/api/v1/posts/bulk-delete', ['ids' => ['not-a-uuid']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ids.0']);
        $this->postJson('/api/v1/posts/bulk-delete', ['ids' => [$id, $id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ids.0']);
        $this->postJson(
            '/api/v1/posts/bulk-delete',
            ['ids' => array_map(fn (): string => PostId::generate()->value, range(1, 101))]
        )
            ->assertUnprocessable()
            ->assertJsonPath('errors.ids.0', 'At most 100 posts can be deleted at once.');
    }

    public function test_requires_authentication(): void
    {
        $this->app->make('auth')
            ->forgetGuards();

        $this->withHeader('Authorization', 'Bearer invalid')
            ->postJson('/api/v1/posts/bulk-delete', ['ids' => [PostId::generate()->value]])
            ->assertUnauthorized();
    }
}
