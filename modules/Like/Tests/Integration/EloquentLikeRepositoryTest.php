<?php

declare(strict_types=1);

namespace Modules\Like\Tests\Integration;

use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Like\Domain\Model\Like;
use Modules\Like\Domain\Model\LikeId;
use Modules\Like\Domain\Repository\LikeRepository;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Exception\PostNotFound;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use Tests\TestCase;

final class EloquentLikeRepositoryTest extends TestCase
{
    use RefreshDatabase;

    private LikeRepository $likes;

    private PostId $post;

    private UserId $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->likes = $this->app->make(LikeRepository::class);
        $this->user = UserId::fromString(UserModel::factory()->create()->id);
        $this->post = PostId::fromString(PostModel::factory()->create(['author_id' => $this->user->value])->id);
    }

    public function test_a_second_like_by_the_same_user_is_ignored_by_the_unique_index(): void
    {
        $this->assertTrue($this->likes->add($this->like()));
        $this->assertFalse($this->likes->add($this->like()));

        $this->assertDatabaseCount('likes', 1);
    }

    public function test_removing_reports_whether_there_was_a_like(): void
    {
        $this->likes->add($this->like());

        $this->assertTrue($this->likes->remove($this->post, $this->user));
        $this->assertFalse($this->likes->remove($this->post, $this->user));
    }

    public function test_liking_a_post_that_no_longer_exists_is_post_not_found(): void
    {
        $this->expectException(PostNotFound::class);

        // In a transaction like the handler: PostgreSQL aborts it on the foreign key violation
        $this->app->make(TransactionManager::class)
            ->run(
                fn () => $this->likes->add(
                    new Like(LikeId::generate(), PostId::generate(), $this->user, new DateTimeImmutable)
                ),
            );
    }

    public function test_likes_disappear_with_their_post(): void
    {
        $this->likes->add($this->like());

        PostModel::query()
            ->whereKey($this->post->value)
            ->delete();

        $this->assertDatabaseCount('likes', 0);
    }

    private function like(): Like
    {
        return new Like(LikeId::generate(), $this->post, $this->user, new DateTimeImmutable);
    }
}
