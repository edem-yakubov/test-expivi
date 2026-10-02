<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Modules\Shared\Domain\Model\PostId;
use Tests\TestCase;

final class ShowPostTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_the_post_with_its_author_for_any_signed_in_user(): void
    {
        $author = UserModel::factory()
            ->create();
        $post = PostModel::factory()
            ->video('https://vimeo.com/76979871', 'Watch this')
            ->create(['author_id' => $author->id]);
        Sanctum::actingAs(UserModel::factory()->create());

        $this->getJson("/api/v1/posts/{$post->id}")
            ->assertOk()
            ->assertExactJson(['data' => [
                'id' => $post->id,
                'type' => 'video',
                'text' => 'Watch this',
                'author' => [
                    'id' => $author->id,
                    'name' => $author->name,
                    'username' => $author->username,
                    'avatar' => null,
                ],
                'video' => ['url' => 'https://vimeo.com/76979871', 'provider' => 'vimeo'],
                'picture' => null,
                'likes_count' => 0,
                'comments_count' => 0,
                'created_at' => $post->created_at->toAtomString(),
                'viewer' => ['can_delete' => false, 'has_liked' => false],
            ]]);
    }

    public function test_the_author_sees_that_they_can_delete_it(): void
    {
        $author = UserModel::factory()
            ->create();
        $post = PostModel::factory()
            ->create(['author_id' => $author->id]);
        Sanctum::actingAs($author);

        $this->getJson("/api/v1/posts/{$post->id}")
            ->assertJsonPath('data.viewer.can_delete', true);
    }

    public function test_an_unknown_post_is_a_404_problem(): void
    {
        Sanctum::actingAs(UserModel::factory()->create());

        $this->getJson('/api/v1/posts/'.PostId::generate()->value)
            ->assertNotFound()
            ->assertJsonPath('type', '/problems/post-not-found');
    }

    public function test_requires_authentication(): void
    {
        $post = PostModel::factory()
            ->create(['author_id' => UserModel::factory()->create()->id]);

        $this->getJson("/api/v1/posts/{$post->id}")
            ->assertUnauthorized();
    }
}
