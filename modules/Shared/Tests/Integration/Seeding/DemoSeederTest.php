<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Integration\Seeding;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\Post\Application\Contract\PostCounters;
use Modules\Shared\Domain\Model\PostId;
use Tests\TestCase;

final class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_demo_content_through_the_use_cases(): void
    {
        Storage::fake('public');
        Notification::fake();

        $this->seed(DemoSeeder::class);

        $this->assertDatabaseHas('users', ['email' => 'demo@example.com', 'username' => 'demo']);
        $this->assertSame(24, DB::table('posts')->count());
        $this->assertSame(6, DB::table('post_pictures')->count());
        $this->assertSame(6, DB::table('images')->where('status', 'ready')->count());

        // The handlers moved the cached counts after each commit; they add up to the rows
        $postIds = DB::table('posts')
            ->pluck('id')
            ->map(fn (string $id): PostId => PostId::fromString($id));
        $counts = $this->app->make(PostCounters::class)
            ->countsOf(array_values($postIds->all()));
        $this->assertSame(DB::table('likes')->count(), array_sum(array_column($counts, 'likes')));
        $this->assertSame(DB::table('comments')->count(), array_sum(array_column($counts, 'comments')));
    }
}
