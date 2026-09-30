<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Unit\Application\Command;

use Modules\Media\Tests\Doubles\FakeImageLibrary;
use Modules\Post\Application\Command\CreatePost;
use Modules\Post\Application\Command\CreatePostHandler;
use Modules\Post\Domain\Event\PostPublished;
use Modules\Post\Domain\Exception\InvalidPostText;
use Modules\Post\Domain\Exception\InvalidVideoUrl;
use Modules\Post\Domain\Model\AllowedVideoHosts;
use Modules\Post\Domain\Model\TextContent;
use Modules\Post\Domain\Model\VideoContent;
use Modules\Post\Domain\Model\VideoProvider;
use Modules\Post\Tests\Doubles\InMemoryPostRepository;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Tests\Doubles\FrozenClock;
use Modules\Shared\Tests\Doubles\ImmediateTransactionManager;
use Modules\Shared\Tests\Doubles\SpyEventBus;
use PHPUnit\Framework\TestCase;

final class CreatePostHandlerTest extends TestCase
{
    private InMemoryPostRepository $posts;

    private SpyEventBus $events;

    private CreatePostHandler $handler;

    protected function setUp(): void
    {
        $this->posts = new InMemoryPostRepository;
        $this->events = new SpyEventBus;
        $this->handler = new CreatePostHandler(
            $this->posts,
            new ImmediateTransactionManager,
            $this->events,
            new FrozenClock,
            new AllowedVideoHosts(['youtube.com', 'youtu.be']),
            new FakeImageLibrary,
        );
    }

    public function test_publishes_a_text_post_for_the_author(): void
    {
        $author = UserId::generate();

        $id = $this->handler->handle(new CreatePost('text', 'Hello, world!', null, null), $author);

        $post = $this->posts->byId($id);
        $this->assertNotNull($post);
        $this->assertTrue($post->isAuthoredBy($author));
        $this->assertInstanceOf(TextContent::class, $post->content);
        $this->assertSame('Hello, world!', $post->content->text->value);
        $this->assertSame('2026-09-30 12:00:00', $post->publishedAt->format('Y-m-d H:i:s'));
        $this->assertInstanceOf(PostPublished::class, $this->events->published[0]);
    }

    public function test_publishes_a_video_post_with_an_optional_caption(): void
    {
        $id = $this->handler->handle(new CreatePost('video', 'A classic', 'https://youtu.be/dQw4w9WgXcQ', null), UserId::generate());

        $content = $this->posts->byId($id)?->content;
        $this->assertInstanceOf(VideoContent::class, $content);
        $this->assertSame(VideoProvider::YouTube, $content->video->provider);
        $this->assertSame('A classic', $content->caption?->value);
    }

    public function test_a_text_post_needs_text(): void
    {
        $this->expectException(InvalidPostText::class);

        $this->handler->handle(new CreatePost('text', null, null, null), UserId::generate());
    }

    public function test_a_video_from_a_site_that_is_not_allowed_is_rejected_before_anything_is_saved(): void
    {
        try {
            $this->handler->handle(new CreatePost('video', null, 'https://vimeo.com/1', null), UserId::generate());
            $this->fail('Expected InvalidVideoUrl.');
        } catch (InvalidVideoUrl) {
            $this->assertSame([], $this->posts->all());
            $this->assertSame([], $this->events->published);
        }
    }
}
