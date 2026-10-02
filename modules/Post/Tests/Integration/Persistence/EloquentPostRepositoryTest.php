<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Integration\Persistence;

use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Domain\Model\AllowedVideoHosts;
use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Model\PostContent;
use Modules\Post\Domain\Model\PostText;
use Modules\Post\Domain\Model\TextContent;
use Modules\Post\Domain\Model\VideoContent;
use Modules\Post\Domain\Model\VideoProvider;
use Modules\Post\Domain\Model\VideoUrl;
use Modules\Post\Domain\Repository\PostRepository;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use Tests\TestCase;

final class EloquentPostRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private PostRepository $posts;

    private UserId $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->posts = $this->app->make(PostRepository::class);
        $this->author = UserId::fromString(UserModel::factory()->create()->id);
    }

    public function test_a_text_post_is_one_row_in_posts(): void
    {
        $post = $this->publish(new TextContent(PostText::fromString('Hello')));

        $loaded = $this->posts->byId($post->id);

        $this->assertInstanceOf(TextContent::class, $loaded?->content);
        $this->assertSame('Hello', $loaded->content->text->value);
        $this->assertTrue($loaded->isAuthoredBy($this->author));
        $this->assertSame('2026-09-30 12:00:00', $loaded->publishedAt->format('Y-m-d H:i:s'));
        $this->assertDatabaseCount('post_videos', 0);
    }

    public function test_a_video_post_is_a_posts_row_plus_a_post_videos_row_sharing_its_id(): void
    {
        $url = VideoUrl::fromString('https://vimeo.com/1', new AllowedVideoHosts([]));
        $post = $this->publish(new VideoContent($url, PostText::fromString('Caption')));

        $this->assertDatabaseHas('posts', ['id' => $post->id->value, 'type' => 'video', 'text' => 'Caption']);
        $this->assertDatabaseHas(
            'post_videos',
            ['post_id' => $post->id->value, 'url' => 'https://vimeo.com/1', 'provider' => 'vimeo']
        );

        $loaded = $this->posts->byId($post->id);
        $this->assertInstanceOf(VideoContent::class, $loaded?->content);
        $this->assertSame(VideoProvider::Vimeo, $loaded->content->video->provider);
        $this->assertSame('Caption', $loaded->content->caption?->value);
    }

    public function test_removing_a_post_removes_its_type_row_too(): void
    {
        $post = $this->publish(new VideoContent(VideoUrl::fromString('https://youtu.be/x', new AllowedVideoHosts([]))));

        $this->posts->remove($post);

        $this->assertNull($this->posts->byId($post->id));
        $this->assertDatabaseCount('posts', 0);
        $this->assertDatabaseCount('post_videos', 0);
    }

    public function test_the_database_itself_refuses_a_text_post_without_text(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('posts_text_post_has_text');

        DB::table('posts')
            ->insert([
                'id' => PostId::generate()->value,
                'author_id' => $this->author->value,
                'type' => 'text',
                'text' => null,
            ]);
    }

    public function test_the_database_itself_refuses_an_unknown_type(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('posts_type_check');

        DB::table('posts')
            ->insert([
                'id' => PostId::generate()->value,
                'author_id' => $this->author->value,
                'type' => 'audio',
                'text' => 'x',
            ]);
    }

    private function publish(PostContent $content): Post
    {
        $post = Post::publish(
            PostId::generate(),
            $this->author,
            $content,
            new DateTimeImmutable('2026-09-30 12:00:00')
        );
        $this->posts->save($post);

        return $post;
    }
}
