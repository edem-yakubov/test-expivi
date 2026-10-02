<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Unit\Application\Command;

use DateTimeImmutable;
use Modules\Media\Tests\Doubles\FakeImageLibrary;
use Modules\Post\Application\Command\BulkDeletePosts;
use Modules\Post\Application\Command\BulkDeletePostsHandler;
use Modules\Post\Domain\Event\PostDeleted;
use Modules\Post\Domain\Model\PictureContent;
use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Model\PostText;
use Modules\Post\Domain\Model\TextContent;
use Modules\Post\Tests\Doubles\FailingPostRepository;
use Modules\Post\Tests\Doubles\InMemoryPostRepository;
use Modules\Shared\Domain\Model\ImageId;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Tests\Doubles\FrozenClock;
use Modules\Shared\Tests\Doubles\ImmediateTransactionManager;
use Modules\Shared\Tests\Doubles\SpyEventBus;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class BulkDeletePostsHandlerTest extends TestCase
{
    public function test_deletes_own_posts_publishes_their_deletion_and_removes_pictures(): void
    {
        $posts = new InMemoryPostRepository;
        $events = new SpyEventBus;
        $images = new FakeImageLibrary;
        $jane = UserId::generate();
        $picture = ImageId::generate();
        $mine = $this->post($jane, new PictureContent($picture));
        $theirs = $this->post(UserId::generate(), new TextContent(PostText::fromString('Hi')));
        $posts->save($mine);
        $posts->save($theirs);

        $result = (new BulkDeletePostsHandler(
            $posts,
            new ImmediateTransactionManager,
            $events,
            new FrozenClock,
            $images
        ))
            ->handle(new BulkDeletePosts([$mine->id->value, $theirs->id->value]), $jane);

        $this->assertSame([$mine->id->value], $result->deleted);
        $this->assertSame([['id' => $theirs->id->value, 'reason' => 'forbidden']], $result->failed);
        $this->assertNull($posts->byId($mine->id));
        $this->assertNotNull($posts->byId($theirs->id));
        $this->assertContainsOnlyInstancesOf(PostDeleted::class, $events->published);
        $this->assertEquals([$picture], $images->removedImages);
    }

    public function test_a_database_failure_deletes_nothing_and_touches_no_files(): void
    {
        $images = new FakeImageLibrary;
        $jane = UserId::generate();
        $repository = new FailingPostRepository([$this->post($jane, new PictureContent(ImageId::generate()))]);

        try {
            (new BulkDeletePostsHandler(
                $repository,
                new ImmediateTransactionManager,
                new SpyEventBus,
                new FrozenClock,
                $images
            ))
                ->handle(new BulkDeletePosts([PostId::generate()->value]), $jane);
            $this->fail('Expected the database failure to surface.');
        } catch (RuntimeException) {
            $this->assertSame([], $images->removedImages);
        }
    }

    private function post(UserId $author, PictureContent|TextContent $content): Post
    {
        return Post::reconstitute(PostId::generate(), $author, $content, new DateTimeImmutable);
    }
}
