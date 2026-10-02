<?php

declare(strict_types=1);

namespace Modules\Comment\Tests\Feature;

use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Comment\Infrastructure\Listener\SendNewCommentNotification;
use Modules\Comment\Infrastructure\Notification\NewCommentNotification;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Modules\Shared\Domain\Model\PostId;
use Tests\TestCase;

final class CommentTest extends TestCase
{
    use RefreshDatabase;

    private UserModel $postAuthor;

    private UserModel $commenter;

    private PostModel $post;

    protected function setUp(): void
    {
        parent::setUp();

        $this->postAuthor = UserModel::factory()
            ->create(['name' => 'Jane Doe', 'email' => 'jane@example.com']);
        $this->commenter = UserModel::factory()
            ->create(['name' => 'John Roe', 'username' => 'john_roe']);
        $this->post = PostModel::factory()
            ->create(['author_id' => $this->postAuthor->id]);
        Sanctum::actingAs($this->commenter);
    }

    public function test_placing_a_comment_returns_it_and_counts_it_on_the_post(): void
    {
        Notification::fake();

        $this->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => '  Great post! '])
            ->assertCreated()
            ->assertJsonPath('data.post_id', $this->post->id)
            ->assertJsonPath('data.text', 'Great post!')
            ->assertJsonPath('data.author.username', 'john_roe')
            ->assertJsonPath('data.viewer.can_delete', true);

        $this->getJson("/api/v1/posts/{$this->post->id}")
            ->assertJsonPath('data.comments_count', 1);
    }

    public function test_the_post_author_is_emailed_from_the_queue_not_during_the_request(): void
    {
        Queue::fake();

        $this->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => 'Great post!'])
            ->assertCreated();

        Queue::assertPushed(
            CallQueuedListener::class,
            fn (CallQueuedListener $job): bool => $job->class === SendNewCommentNotification::class
        );
    }

    public function test_the_email_tells_the_post_author_who_said_what(): void
    {
        Notification::fake();

        $this->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => 'Great post!'])
            ->assertCreated();

        Notification::assertSentOnDemand(
            NewCommentNotification::class,
            function (NewCommentNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool {
                $mail = $notification->toMail($notifiable);

                return $notifiable->routes['mail'] === ['jane@example.com' => 'Jane Doe']
                    && $mail->subject === 'John Roe commented on your post'
                    && in_array('“Great post!”', $mail->introLines, true);
            }
        );
    }

    public function test_commenting_on_your_own_post_sends_no_email(): void
    {
        Notification::fake();
        Sanctum::actingAs($this->postAuthor);

        $this->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => 'Thanks all'])
            ->assertCreated();

        Notification::assertNothingSent();
    }

    public function test_rejects_missing_blank_and_too_long_comments(): void
    {
        $this->postJson("/api/v1/posts/{$this->post->id}/comments", [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['text']);
        $this->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => '   '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['text']);
        $this->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => str_repeat('a', 501)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['text']);

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_comments_on_an_unknown_post_are_a_404_problem(): void
    {
        $this->postJson('/api/v1/posts/'.PostId::generate()->value.'/comments', ['text' => 'Hi'])
            ->assertNotFound()
            ->assertJsonPath('type', '/problems/post-not-found');

        $this->getJson('/api/v1/posts/'.PostId::generate()->value.'/comments')
            ->assertNotFound();
    }

    public function test_a_posts_comments_are_listed_oldest_first_page_by_page(): void
    {
        Notification::fake();
        foreach (['first', 'second', 'third'] as $text) {
            $this->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => $text]);
        }

        $page = $this->getJson("/api/v1/posts/{$this->post->id}/comments?limit=2")
            ->assertOk();
        $this->assertSame(['first', 'second'], array_column($page->json('data'), 'text'));

        $cursor = urlencode((string) $page->json('meta.next_cursor'));
        $next = $this->getJson("/api/v1/posts/{$this->post->id}/comments?limit=2&cursor={$cursor}");
        $this->assertSame(['third'], array_column($next->json('data'), 'text'));
        $this->assertNull($next->json('meta.next_cursor'));
    }

    public function test_only_the_author_can_delete_a_comment_and_the_count_follows(): void
    {
        Notification::fake();
        $id = (string) $this->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => 'Hi'])
            ->json('data.id');

        Sanctum::actingAs($this->postAuthor);
        $this->deleteJson("/api/v1/comments/{$id}")
            ->assertForbidden()
            ->assertJsonPath('type', '/problems/not-comment-author');

        Sanctum::actingAs($this->commenter);
        $this->deleteJson("/api/v1/comments/{$id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('comments', ['id' => $id]);
        $this->getJson("/api/v1/posts/{$this->post->id}")
            ->assertJsonPath('data.comments_count', 0);
        $this->deleteJson('/api/v1/comments/'.CommentId::generate()->value)
            ->assertNotFound()
            ->assertJsonPath('type', '/problems/comment-not-found');
    }

    public function test_comments_are_deleted_with_their_post(): void
    {
        Notification::fake();
        $this->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => 'Hi']);

        Sanctum::actingAs($this->postAuthor);
        $this->deleteJson("/api/v1/posts/{$this->post->id}")
            ->assertNoContent();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_a_users_comments_are_listed_newest_first_across_posts(): void
    {
        Notification::fake();
        $otherPost = PostModel::factory()
            ->create(['author_id' => $this->postAuthor->id]);
        $this->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => 'first']);
        $this->postJson("/api/v1/posts/{$otherPost->id}/comments", ['text' => 'second']);

        $response = $this->getJson("/api/v1/users/{$this->commenter->id}/comments")
            ->assertOk();

        $this->assertSame(['second', 'first'], array_column($response->json('data'), 'text'));
        $this->assertSame($otherPost->id, $response->json('data.0.post_id'));
    }

    public function test_requires_authentication(): void
    {
        $this->app->make('auth')
            ->forgetGuards();

        $this->withHeader('Authorization', 'Bearer invalid')
            ->postJson("/api/v1/posts/{$this->post->id}/comments", ['text' => 'Hi'])
            ->assertUnauthorized();
    }
}
