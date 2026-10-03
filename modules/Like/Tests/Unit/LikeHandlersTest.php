<?php

declare(strict_types=1);

namespace Modules\Like\Tests\Unit;

use Closure;
use Modules\Like\Application\Command\LikePostHandler;
use Modules\Like\Application\Command\UnlikePostHandler;
use Modules\Like\Domain\Exception\PostNotFound;
use Modules\Like\Tests\Doubles\InMemoryLikeRepository;
use Modules\Post\Tests\Doubles\FakePostCounters;
use Modules\Post\Tests\Doubles\FakePostDirectory;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Tests\Doubles\FrozenClock;
use Modules\Shared\Tests\Doubles\ImmediateTransactionManager;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class LikeHandlersTest extends TestCase
{
    private LikePostHandler $like;

    private UnlikePostHandler $unlike;

    private PostId $post;

    private InMemoryLikeRepository $likes;

    private FakePostDirectory $posts;

    private FakePostCounters $counters;

    protected function setUp(): void
    {
        $this->likes = new InMemoryLikeRepository;
        $this->posts = new FakePostDirectory;
        $this->counters = new FakePostCounters;
        $this->like = new LikePostHandler(
            $this->likes,
            $this->posts,
            $this->counters,
            new ImmediateTransactionManager,
            new FrozenClock,
        );
        $this->unlike = new UnlikePostHandler(
            $this->likes,
            $this->posts,
            $this->counters,
            new ImmediateTransactionManager
        );

        $this->post = PostId::generate();
        $this->posts->add($this->post, UserId::generate());
    }

    public function test_liking_twice_counts_once(): void
    {
        $jane = UserId::generate();

        $this->assertSame(1, $this->like->handle($this->post, $jane)->likesCount);
        $second = $this->like->handle($this->post, $jane);

        $this->assertTrue($second->liked);
        $this->assertSame(1, $second->likesCount);
    }

    public function test_each_user_counts_once(): void
    {
        $this->like->handle($this->post, UserId::generate());

        $this->assertSame(2, $this->like->handle($this->post, UserId::generate())->likesCount);
    }

    public function test_unliking_is_idempotent_and_never_goes_below_zero(): void
    {
        $jane = UserId::generate();
        $this->like->handle($this->post, $jane);

        $this->assertSame(0, $this->unlike->handle($this->post, $jane)->likesCount);
        $again = $this->unlike->handle($this->post, $jane);

        $this->assertFalse($again->liked);
        $this->assertSame(0, $again->likesCount);
    }

    public function test_a_like_whose_commit_fails_is_never_counted(): void
    {
        // The count lives in the cache, outside the transaction: it may only move once the like is committed
        $failingCommit = new class implements TransactionManager
        {
            public function run(Closure $work): mixed
            {
                $work();

                throw new RuntimeException('The commit failed.');
            }
        };
        $like = new LikePostHandler($this->likes, $this->posts, $this->counters, $failingCommit, new FrozenClock);

        try {
            $like->handle($this->post, UserId::generate());
        } catch (RuntimeException $exception) {
            $this->assertSame('The commit failed.', $exception->getMessage());
        }

        $this->assertSame(0, $this->counters->likes($this->post));
    }

    public function test_an_unknown_post_cannot_be_liked(): void
    {
        $this->expectException(PostNotFound::class);

        $this->like->handle(PostId::generate(), UserId::generate());
    }
}
