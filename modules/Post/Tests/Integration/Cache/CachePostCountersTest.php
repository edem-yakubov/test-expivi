<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Integration\Cache;

use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Application\Contract\CommentCounts;
use Modules\Post\Application\Contract\LikeCounts;
use Modules\Post\Infrastructure\Cache\CachePostCounters;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Modules\Shared\Domain\Model\PostId;
use Tests\TestCase;

final class CachePostCountersTest extends TestCase
{
    use RefreshDatabase;

    private PostId $post;

    protected function setUp(): void
    {
        parent::setUp();

        $author = UserModel::factory()
            ->create();
        $this->post = PostId::fromString(PostModel::factory()->create(['author_id' => $author->id])->id);
    }

    public function test_counts_the_cache_lacks_are_recounted_from_the_rows_with_one_query_per_table(): void
    {
        $this->like(2);
        $this->comment();

        DB::enableQueryLog();
        $counts = $this->counters()
            ->countsOf([$this->post]);

        $this->assertSame([$this->post->value => ['likes' => 2, 'comments' => 1]], $counts);
        $this->assertCount(2, DB::getQueryLog());
    }

    public function test_cached_counts_are_served_without_a_query(): void
    {
        $this->like(2);
        $this->counters()
            ->countsOf([$this->post]);
        $this->like(1);

        DB::enableQueryLog();

        $this->assertSame(2, $this->counters()->likes($this->post));
        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_a_change_moves_a_cached_count_without_recounting(): void
    {
        $this->like(2);
        $this->counters()
            ->countsOf([$this->post]);
        $this->like(1);

        DB::enableQueryLog();

        $this->assertSame(3, $this->counters()->incrementLikes($this->post));
        $this->assertSame(2, $this->counters()->decrementLikes($this->post));
        $this->assertCount(0, DB::getQueryLog());
    }

    public function test_a_change_to_a_count_the_cache_lacks_recounts_it_and_caches_it(): void
    {
        $this->like(3);

        $this->assertSame(3, $this->counters()->incrementLikes($this->post));
        $this->assertSame(3, Cache::get("posts:{$this->post->value}:likes"));
    }

    public function test_the_cached_counts_of_a_deleted_post_are_dropped(): void
    {
        $this->counters()
            ->countsOf([$this->post]);

        $this->counters()
            ->forget($this->post);

        $this->assertNull(Cache::get("posts:{$this->post->value}:likes"));
        $this->assertNull(Cache::get("posts:{$this->post->value}:comments"));
    }

    public function test_cached_counts_expire_and_are_recounted(): void
    {
        config(['posts.counters.ttl' => 60]);
        $this->counters()
            ->countsOf([$this->post]);
        $this->like(1);

        $this->travel(61)
            ->seconds();

        $this->assertSame(1, $this->counters()->likes($this->post));
    }

    public function test_counts_live_in_redis(): void
    {
        // Outside the tests the application's cache store is Redis, so run the same counter against it
        $store = Cache::store('redis');
        $counters = new CachePostCounters(
            $store,
            $this->app->make(LikeCounts::class),
            $this->app->make(CommentCounts::class),
            $this->app->make(Config::class),
        );
        $this->like(2);

        try {
            $this->assertSame(2, $counters->likes($this->post));
            $this->like(1);
            $this->assertSame(3, $counters->incrementLikes($this->post));
            $this->assertSame(['likes' => 3, 'comments' => 0], $counters->countsOf([$this->post])[$this->post->value]);
        } finally {
            $store->deleteMultiple(["posts:{$this->post->value}:likes", "posts:{$this->post->value}:comments"]);
        }
    }

    private function counters(): CachePostCounters
    {
        return $this->app->make(CachePostCounters::class);
    }

    private function like(int $fans): void
    {
        foreach (UserModel::factory()->count($fans)->create() as $fan) {
            DB::table('likes')
                ->insert([
                    'id' => (string) Str::uuid7(),
                    'post_id' => $this->post->value,
                    'user_id' => $fan->id,
                    'created_at' => now(),
                ]);
        }
    }

    private function comment(): void
    {
        DB::table('comments')
            ->insert([
                'id' => (string) Str::uuid7(),
                'post_id' => $this->post->value,
                'author_id' => UserModel::factory()
                    ->create()->id,
                'text' => 'Nice',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
    }
}
