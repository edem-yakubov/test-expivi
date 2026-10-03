<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Integration\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Application\Contract\PostCounters;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Modules\Shared\Domain\Model\PostId;
use Tests\TestCase;

final class ReconcileCountersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_recounts_every_post_from_its_rows_and_refreshes_the_cached_counts(): void
    {
        $author = UserModel::factory()
            ->create();
        $drifted = PostModel::factory()
            ->create(['author_id' => $author->id]);
        $quiet = PostModel::factory()
            ->create(['author_id' => $author->id]);
        DB::table('likes')
            ->insert([
                'id' => (string) Str::uuid7(),
                'post_id' => $drifted->id,
                'user_id' => $author->id,
                'created_at' => now(),
            ]);
        DB::table('comments')
            ->insert([
                'id' => (string) Str::uuid7(),
                'post_id' => $drifted->id,
                'author_id' => $author->id,
                'text' => 'Hi',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        // Cached counts that drifted from the rows, e.g. after a manual database edit
        Cache::put("posts:{$drifted->id}:likes", 7, 3600);
        Cache::put("posts:{$drifted->id}:comments", 0, 3600);

        $this->assertSame(0, Artisan::call('posts:reconcile-counters'));

        $this->assertStringContainsString('Refreshed the counts of 2 post(s).', Artisan::output());
        $counts = $this->app->make(PostCounters::class)
            ->countsOf([PostId::fromString($drifted->id), PostId::fromString($quiet->id)]);
        $this->assertSame(['likes' => 1, 'comments' => 1], $counts[$drifted->id]);
        $this->assertSame(['likes' => 0, 'comments' => 0], $counts[$quiet->id]);
    }
}
