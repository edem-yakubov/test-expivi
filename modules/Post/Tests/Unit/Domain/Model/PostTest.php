<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Unit\Domain\Model;

use DateTimeImmutable;
use Modules\Post\Domain\Event\PostDeleted;
use Modules\Post\Domain\Event\PostPublished;
use Modules\Post\Domain\Exception\NotPostAuthor;
use Modules\Post\Domain\Model\AllowedVideoHosts;
use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Model\PostText;
use Modules\Post\Domain\Model\PostType;
use Modules\Post\Domain\Model\TextContent;
use Modules\Post\Domain\Model\VideoContent;
use Modules\Post\Domain\Model\VideoUrl;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use PHPUnit\Framework\TestCase;

final class PostTest extends TestCase
{
    private UserId $author;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->author = UserId::generate();
        $this->now = new DateTimeImmutable('2026-09-30 12:00:00');
    }

    public function test_publishing_records_a_post_published_event_with_the_type(): void
    {
        $url = VideoUrl::fromString('https://youtu.be/x', new AllowedVideoHosts([]));
        $video = new VideoContent($url, PostText::fromString('Look'));

        $post = Post::publish(PostId::generate(), $this->author, $video, $this->now);

        $events = $post->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(PostPublished::class, $events[0]);
        $this->assertSame(PostType::Video, $events[0]->type);
        $this->assertTrue($events[0]->authorId->equals($this->author));
        $this->assertSame('Look', $post->content->text()?->value);
    }

    public function test_the_author_can_delete_the_post(): void
    {
        $post = $this->textPost();

        $post->delete($this->author, $this->now);

        $events = $post->releaseEvents();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(PostDeleted::class, $events[0]);
        $this->assertTrue($events[0]->postId->equals($post->id));
    }

    public function test_nobody_else_can_delete_the_post(): void
    {
        $post = $this->textPost();

        try {
            $post->delete(UserId::generate(), $this->now);
            $this->fail('Expected NotPostAuthor.');
        } catch (NotPostAuthor $exception) {
            $this->assertSame('Only the author can delete this post.', $exception->getMessage());
        }

        $this->assertSame([], $post->releaseEvents());
    }

    private function textPost(): Post
    {
        return Post::reconstitute(
            PostId::generate(),
            $this->author,
            new TextContent(PostText::fromString('Hi')),
            $this->now
        );
    }
}
