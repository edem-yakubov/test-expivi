<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Integration\Console;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Tests\TestCase;

final class ReconcileCountersCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_fixes_counters_that_drifted_from_the_likes_and_comments_tables(): void
    {
        $author = UserModel::factory()
            ->create();
        $drifted = PostModel::factory()
            ->create(['author_id' => $author->id]);
        $untouched = PostModel::factory()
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
        DB::table('posts')
            ->where('id', $drifted->id)
            ->update(['likes_count' => 7, 'comments_count' => 0]);

        $this->assertSame(0, Artisan::call('posts:reconcile-counters'));

        $this->assertStringContainsString('Fixed 1 post counter(s).', Artisan::output());
        $this->assertDatabaseHas('posts', ['id' => $drifted->id, 'likes_count' => 1, 'comments_count' => 1]);
        $this->assertDatabaseHas('posts', ['id' => $untouched->id, 'likes_count' => 0, 'comments_count' => 0]);
    }
}
