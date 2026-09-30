<?php

declare(strict_types=1);

namespace Modules\Shared\Tests\Integration\Seeding;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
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
        $this->assertSame((int) DB::table('likes')->count(), (int) DB::table('posts')->sum('likes_count'));
        $this->assertSame((int) DB::table('comments')->count(), (int) DB::table('posts')->sum('comments_count'));
    }
}
