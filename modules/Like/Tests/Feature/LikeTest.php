<?php

declare(strict_types=1);

namespace Modules\Like\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Modules\Shared\Domain\Model\PostId;
use Tests\TestCase;

final class LikeTest extends TestCase
{
    use RefreshDatabase;

    private PostModel $post;

    protected function setUp(): void
    {
        parent::setUp();

        $this->post = PostModel::factory()
            ->create(['author_id' => UserModel::factory()->create()->id]);
    }

    public function test_liking_is_idempotent(): void
    {
        Sanctum::actingAs(UserModel::factory()->create());

        $this->putJson("/api/v1/posts/{$this->post->id}/like")
            ->assertOk()
            ->assertExactJson(['data' => ['post_id' => $this->post->id, 'liked' => true, 'likes_count' => 1]]);

        $this->putJson("/api/v1/posts/{$this->post->id}/like")
            ->assertOk()
            ->assertJsonPath('data.likes_count', 1);

        $this->assertDatabaseCount('likes', 1);
    }

    public function test_unliking_is_idempotent(): void
    {
        Sanctum::actingAs(UserModel::factory()->create());
        $this->putJson("/api/v1/posts/{$this->post->id}/like");

        $this->deleteJson("/api/v1/posts/{$this->post->id}/like")
            ->assertOk()
            ->assertExactJson(['data' => ['post_id' => $this->post->id, 'liked' => false, 'likes_count' => 0]]);

        $this->deleteJson("/api/v1/posts/{$this->post->id}/like")
            ->assertOk()
            ->assertJsonPath('data.likes_count', 0);
    }

    public function test_the_post_shows_its_like_count_and_whether_the_viewer_likes_it(): void
    {
        $jane = UserModel::factory()
            ->create();
        $john = UserModel::factory()
            ->create();

        Sanctum::actingAs($jane);
        $this->putJson("/api/v1/posts/{$this->post->id}/like");
        $this->getJson("/api/v1/posts/{$this->post->id}")
            ->assertJsonPath('data.likes_count', 1)
            ->assertJsonPath('data.viewer.has_liked', true);

        Sanctum::actingAs($john);
        $this->putJson("/api/v1/posts/{$this->post->id}/like");
        $this->deleteJson("/api/v1/posts/{$this->post->id}/like");
        $this->getJson("/api/v1/posts/{$this->post->id}")
            ->assertJsonPath('data.likes_count', 1)
            ->assertJsonPath('data.viewer.has_liked', false);
    }

    public function test_an_unknown_post_is_a_404_problem(): void
    {
        Sanctum::actingAs(UserModel::factory()->create());

        $this->putJson('/api/v1/posts/'.PostId::generate()->value.'/like')
            ->assertNotFound()
            ->assertJsonPath('type', '/problems/post-not-found');

        $this->deleteJson('/api/v1/posts/'.PostId::generate()->value.'/like')
            ->assertNotFound();
    }

    public function test_requires_authentication(): void
    {
        $this->putJson("/api/v1/posts/{$this->post->id}/like")
            ->assertUnauthorized();
        $this->deleteJson("/api/v1/posts/{$this->post->id}/like")
            ->assertUnauthorized();
    }
}
