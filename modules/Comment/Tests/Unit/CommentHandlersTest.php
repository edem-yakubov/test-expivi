<?php

declare(strict_types=1);

namespace Modules\Comment\Tests\Unit;

use DateTimeImmutable;
use Modules\Comment\Application\Command\DeleteCommentHandler;
use Modules\Comment\Application\Command\NotifyPostAuthorHandler;
use Modules\Comment\Application\Command\PlaceComment;
use Modules\Comment\Application\Command\PlaceCommentHandler;
use Modules\Comment\Domain\Event\CommentPlaced;
use Modules\Comment\Domain\Exception\CommentNotFound;
use Modules\Comment\Domain\Exception\NotCommentAuthor;
use Modules\Comment\Domain\Exception\PostNotFound;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Comment\Tests\Doubles\InMemoryCommentRepository;
use Modules\Comment\Tests\Doubles\SpyPostAuthorNotifier;
use Modules\Identity\Tests\Doubles\FakeUserDirectory;
use Modules\Post\Tests\Doubles\FakePostCounters;
use Modules\Post\Tests\Doubles\FakePostDirectory;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Tests\Doubles\FrozenClock;
use Modules\Shared\Tests\Doubles\ImmediateTransactionManager;
use Modules\Shared\Tests\Doubles\SpyEventBus;
use PHPUnit\Framework\TestCase;

final class CommentHandlersTest extends TestCase
{
    private InMemoryCommentRepository $comments;

    private FakePostCounters $counters;

    private SpyEventBus $events;

    private FakeUserDirectory $users;

    private SpyPostAuthorNotifier $notifier;

    private PostId $post;

    private UserId $postAuthor;

    private UserId $commenter;

    protected function setUp(): void
    {
        $this->comments = new InMemoryCommentRepository;
        $this->counters = new FakePostCounters;
        $this->events = new SpyEventBus;
        $this->users = new FakeUserDirectory;
        $this->notifier = new SpyPostAuthorNotifier;

        $this->postAuthor = $this->users->add('Jane Doe', 'jane')->id;
        $this->commenter = $this->users->add('John Roe', 'john')->id;
        $this->post = PostId::generate();
    }

    public function test_placing_a_comment_counts_it_and_publishes_who_to_notify(): void
    {
        $id = $this->place($this->commenter);

        $this->assertNotNull($this->comments->byId($id));
        $this->assertSame(1, $this->counters->comments[$this->post->value]);
        $event = $this->events->published[0];
        $this->assertInstanceOf(CommentPlaced::class, $event);
        $this->assertTrue($event->postAuthorId->equals($this->postAuthor));
    }

    public function test_a_post_that_does_not_exist_cannot_be_commented(): void
    {
        $this->expectException(PostNotFound::class);

        (new PlaceCommentHandler(
            $this->comments,
            new FakePostDirectory,
            $this->counters,
            new ImmediateTransactionManager,
            $this->events,
            new FrozenClock
        ))
            ->handle(PostId::generate(), new PlaceComment('Hi'), $this->commenter);
    }

    public function test_the_post_author_is_emailed_about_someone_elses_comment(): void
    {
        $this->place($this->commenter, 'Great post!');

        $this->notifyHandler()
            ->handle($this->placedEvent());

        $this->assertCount(1, $this->notifier->sent);
        $notice = $this->notifier->sent[0];
        $this->assertSame('jane@example.com', $notice->recipientEmail);
        $this->assertSame('John Roe', $notice->commenterName);
        $this->assertSame('Great post!', $notice->commentText);
    }

    public function test_nobody_is_emailed_about_a_comment_on_their_own_post(): void
    {
        $this->place($this->postAuthor);

        $this->notifyHandler()
            ->handle($this->placedEvent());

        $this->assertSame([], $this->notifier->sent);
    }

    public function test_nobody_is_emailed_about_a_comment_deleted_before_the_job_ran(): void
    {
        $id = $this->place($this->commenter);
        $this->deleteHandler()
            ->handle($id, $this->commenter);

        $this->notifyHandler()
            ->handle($this->placedEvent());

        $this->assertSame([], $this->notifier->sent);
    }

    public function test_only_the_author_deletes_and_the_count_follows(): void
    {
        $id = $this->place($this->commenter);

        try {
            $this->deleteHandler()
                ->handle($id, $this->postAuthor);
            $this->fail('Expected NotCommentAuthor: the post author is not the comment author.');
        } catch (NotCommentAuthor) {
            $this->assertNotNull($this->comments->byId($id));
        }

        $this->deleteHandler()
            ->handle($id, $this->commenter);
        $this->assertNull($this->comments->byId($id));
        $this->assertSame(0, $this->counters->comments[$this->post->value]);
    }

    public function test_an_unknown_comment_is_not_found(): void
    {
        $this->expectException(CommentNotFound::class);

        $this->deleteHandler()
            ->handle(CommentId::generate(), $this->commenter);
    }

    private function place(UserId $author, string $text = 'Hi'): CommentId
    {
        $posts = new FakePostDirectory;
        $posts->add($this->post, $this->postAuthor);

        return (new PlaceCommentHandler(
            $this->comments,
            $posts,
            $this->counters,
            new ImmediateTransactionManager,
            $this->events,
            new FrozenClock(
                new DateTimeImmutable
            )
        ))
            ->handle($this->post, new PlaceComment($text), $author);
    }

    private function placedEvent(): CommentPlaced
    {
        $event = $this->events->published[0];
        $this->assertInstanceOf(CommentPlaced::class, $event);

        return $event;
    }

    private function deleteHandler(): DeleteCommentHandler
    {
        return new DeleteCommentHandler(
            $this->comments,
            $this->counters,
            new ImmediateTransactionManager,
            new SpyEventBus,
            new FrozenClock
        );
    }

    private function notifyHandler(): NotifyPostAuthorHandler
    {
        return new NotifyPostAuthorHandler($this->comments, $this->users, $this->notifier);
    }
}
