<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Unit\Application\Command;

use DateTimeImmutable;
use Modules\Media\Tests\Doubles\FakeImageLibrary;
use Modules\Post\Application\Command\DeletePostHandler;
use Modules\Post\Domain\Event\PostDeleted;
use Modules\Post\Domain\Exception\NotPostAuthor;
use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Model\PostText;
use Modules\Post\Domain\Model\TextContent;
use Modules\Post\Tests\Doubles\InMemoryPostRepository;
use Modules\Shared\Domain\Exception\PostNotFound;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Tests\Doubles\FrozenClock;
use Modules\Shared\Tests\Doubles\ImmediateTransactionManager;
use Modules\Shared\Tests\Doubles\SpyEventBus;
use PHPUnit\Framework\TestCase;

final class DeletePostHandlerTest extends TestCase
{
    private InMemoryPostRepository $posts;

    private SpyEventBus $events;

    private DeletePostHandler $handler;

    private UserId $author;

    private Post $post;

    protected function setUp(): void
    {
        $this->posts = new InMemoryPostRepository;
        $this->events = new SpyEventBus;
        $this->handler = new DeletePostHandler(
            $this->posts,
            new ImmediateTransactionManager,
            $this->events,
            new FrozenClock,
            new FakeImageLibrary
        );

        $this->author = UserId::generate();
        $this->post = Post::reconstitute(
            PostId::generate(),
            $this->author,
            new TextContent(PostText::fromString('Hi')),
            new DateTimeImmutable
        );
        $this->posts->save($this->post);
    }

    public function test_the_author_deletes_the_post(): void
    {
        $this->handler->handle($this->post->id, $this->author);

        $this->assertNull($this->posts->byId($this->post->id));
        $this->assertCount(1, $this->events->published);
        $this->assertInstanceOf(PostDeleted::class, $this->events->published[0]);
    }

    public function test_another_user_cannot_delete_the_post(): void
    {
        try {
            $this->handler->handle($this->post->id, UserId::generate());
            $this->fail('Expected NotPostAuthor.');
        } catch (NotPostAuthor) {
            $this->assertNotNull($this->posts->byId($this->post->id));
            $this->assertSame([], $this->events->published);
        }
    }

    public function test_an_unknown_post_is_not_found(): void
    {
        $this->expectException(PostNotFound::class);

        $this->handler->handle(PostId::generate(), $this->author);
    }
}
