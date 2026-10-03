<?php

declare(strict_types=1);

namespace Modules\Like\Tests\Unit;

use Modules\Like\Application\Command\LikePostHandler;
use Modules\Like\Application\Command\UnlikePostHandler;
use Modules\Like\Domain\Event\PostLiked;
use Modules\Like\Domain\Event\PostUnliked;
use Modules\Like\Tests\Doubles\InMemoryLikeRepository;
use Modules\Post\Tests\Doubles\FakePostCounters;
use Modules\Post\Tests\Doubles\FakePostDirectory;
use Modules\Shared\Domain\Exception\PostNotFound;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Tests\Doubles\FrozenClock;
use Modules\Shared\Tests\Doubles\ImmediateTransactionManager;
use Modules\Shared\Tests\Doubles\SpyEventBus;
use PHPUnit\Framework\TestCase;

final class LikeHandlersTest extends TestCase
{
    private LikePostHandler $like;

    private UnlikePostHandler $unlike;

    private PostId $post;

    private InMemoryLikeRepository $likes;

    private FakePostDirectory $posts;

    private FakePostCounters $counters;

    private SpyEventBus $events;

    protected function setUp(): void
    {
        $this->likes = new InMemoryLikeRepository;
        $this->posts = new FakePostDirectory;
        $this->counters = new FakePostCounters;
        $this->events = new SpyEventBus;
        $this->like = new LikePostHandler(
            $this->likes,
            $this->posts,
            $this->counters,
            new ImmediateTransactionManager,
            $this->events,
            new FrozenClock,
        );
        $this->unlike = new UnlikePostHandler(
            $this->likes,
            $this->posts,
            $this->counters,
            new ImmediateTransactionManager,
            $this->events,
            new FrozenClock,
        );
        $this->post = PostId::generate();
        $this->posts->add($this->post, UserId::generate());
    }

    public function test_liking_twice_publishes_one_like(): void
    {
        $jane = UserId::generate();

        $this->like->handle($this->post, $jane);
        $second = $this->like->handle($this->post, $jane);

        $this->assertTrue($second->liked);
        $this->assertCount(1, $this->events->published);
        $event = $this->events->published[0];
        $this->assertInstanceOf(PostLiked::class, $event);
        $this->assertTrue($event->postId->equals($this->post));
        $this->assertTrue($event->userId->equals($jane));
    }

    public function test_each_user_likes_once(): void
    {
        $this->like->handle($this->post, UserId::generate());
        $this->like->handle($this->post, UserId::generate());

        $this->assertCount(2, $this->events->published);
        $this->assertContainsOnlyInstancesOf(PostLiked::class, $this->events->published);
    }

    public function test_unliking_is_idempotent(): void
    {
        $jane = UserId::generate();
        $this->like->handle($this->post, $jane);

        $this->unlike->handle($this->post, $jane);
        $again = $this->unlike->handle($this->post, $jane);

        $this->assertFalse($again->liked);
        $this->assertCount(2, $this->events->published);
        $this->assertInstanceOf(PostUnliked::class, $this->events->published[1]);
    }

    public function test_the_answer_carries_the_posts_like_count(): void
    {
        // The Post module moves the count when the event is dispatched; the handlers only read it
        $this->counters->likes[$this->post->value] = 5;

        $this->assertSame(5, $this->like->handle($this->post, UserId::generate())->likesCount);
        $this->assertSame(5, $this->unlike->handle($this->post, UserId::generate())->likesCount);
    }

    public function test_an_unknown_post_cannot_be_liked(): void
    {
        $this->expectException(PostNotFound::class);

        $this->like->handle(PostId::generate(), UserId::generate());
    }
}
