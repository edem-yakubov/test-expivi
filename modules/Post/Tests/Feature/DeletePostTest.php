<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Domain\Event\PostDeleted;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Modules\Shared\Domain\Model\PostId;
use Tests\TestCase;

final class DeletePostTest extends TestCase
{
    use RefreshDatabase;

    private UserModel $author;

    private PostModel $post;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = UserModel::factory()
            ->create();
        $this->post = PostModel::factory()
            ->video()
            ->create(['author_id' => $this->author->id]);
    }

    public function test_the_author_deletes_the_post_and_everything_it_owns(): void
    {
        Event::fake([PostDeleted::class]);
        Sanctum::actingAs($this->author);

        $this->deleteJson("/api/v1/posts/{$this->post->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('posts', ['id' => $this->post->id]);
        $this->assertDatabaseMissing('post_videos', ['post_id' => $this->post->id]);
        Event::assertDispatched(
            PostDeleted::class,
            fn (PostDeleted $event): bool => $event->postId->value === $this->post->id
        );
    }

    public function test_another_user_gets_a_403_problem_and_the_post_stays(): void
    {
        Sanctum::actingAs(UserModel::factory()->create());

        $this->deleteJson("/api/v1/posts/{$this->post->id}")
            ->assertForbidden()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => '/problems/not-post-author',
                'title' => 'Not post author',
                'status' => 403,
                'detail' => 'Only the author can delete this post.',
            ]);

        $this->assertDatabaseHas('posts', ['id' => $this->post->id]);
    }

    public function test_an_unknown_post_is_a_404_problem(): void
    {
        Sanctum::actingAs($this->author);

        $this->deleteJson('/api/v1/posts/'.PostId::generate()->value)
            ->assertNotFound()
            ->assertJsonPath('type', '/problems/post-not-found');
    }

    public function test_requires_authentication(): void
    {
        $this->deleteJson("/api/v1/posts/{$this->post->id}")
            ->assertUnauthorized();

        $this->assertDatabaseHas('posts', ['id' => $this->post->id]);
    }
}
