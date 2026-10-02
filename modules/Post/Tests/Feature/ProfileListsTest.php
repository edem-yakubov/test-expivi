<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Modules\Shared\Domain\Model\UserId;
use Tests\TestCase;

final class ProfileListsTest extends TestCase
{
    use RefreshDatabase;

    private UserModel $jane;

    private UserModel $john;

    protected function setUp(): void
    {
        parent::setUp();

        $this->jane = UserModel::factory()
            ->create();
        $this->john = UserModel::factory()
            ->create();
        Sanctum::actingAs($this->john);
    }

    public function test_a_users_posts_newest_first_and_only_theirs(): void
    {
        $older = $this->postAt(1, $this->jane);
        $newer = $this->postAt(2, $this->jane);
        $this->postAt(3, $this->john);

        $response = $this->getJson("/api/v1/users/{$this->jane->id}/posts")
            ->assertOk();

        $this->assertSame([$newer->id, $older->id], array_column($response->json('data'), 'id'));
    }

    public function test_a_users_posts_are_paginated(): void
    {
        foreach (range(1, 3) as $i) {
            $this->postAt($i, $this->jane);
        }

        $first = $this->getJson("/api/v1/users/{$this->jane->id}/posts?limit=2")
            ->assertJsonCount(2, 'data');
        $this->getJson(
            "/api/v1/users/{$this->jane->id}/posts?limit=2&cursor=".urlencode((string) $first->json('meta.next_cursor'))
        )
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.next_cursor', null);
    }

    public function test_liked_posts_come_most_recently_liked_first(): void
    {
        $oldPost = $this->postAt(1, $this->john);
        $newPost = $this->postAt(2, $this->john);

        Sanctum::actingAs($this->jane);
        $this->putJson("/api/v1/posts/{$newPost->id}/like");
        usleep(2_000);
        $this->putJson("/api/v1/posts/{$oldPost->id}/like");

        $response = $this->getJson("/api/v1/users/{$this->jane->id}/liked-posts")
            ->assertOk();

        $this->assertSame([$oldPost->id, $newPost->id], array_column($response->json('data'), 'id'));
        $this->assertTrue($response->json('data.0.viewer.has_liked'));
    }

    public function test_an_unknown_user_is_a_404_problem(): void
    {
        foreach (['posts', 'liked-posts', 'comments'] as $list) {
            $this->getJson('/api/v1/users/'.UserId::generate()->value."/{$list}")
                ->assertNotFound()
                ->assertJsonPath('type', '/problems/user-not-found');
        }
    }

    public function test_the_profile_header_counts_posts_likes_and_comments(): void
    {
        $janesPost = $this->postAt(1, $this->jane);
        $johnsPost = $this->postAt(2, $this->john);
        $this->postAt(3, $this->jane);

        Sanctum::actingAs($this->jane);
        $this->putJson("/api/v1/posts/{$johnsPost->id}/like");
        $this->postJson("/api/v1/posts/{$janesPost->id}/comments", ['text' => 'mine']);

        $this->getJson("/api/v1/users/{$this->jane->id}")
            ->assertOk()
            ->assertJsonPath('data.counts', ['posts' => 2, 'liked_posts' => 1, 'comments' => 1]);
    }

    private function postAt(int $offsetMilliseconds, UserModel $author): PostModel
    {
        return PostModel::factory()
            ->create([
                'id' => (string) Str::uuid7(
                    CarbonImmutable::parse('2026-09-30 12:00:00')
                        ->addMilliseconds($offsetMilliseconds)
                ),
                'author_id' => $author->id,
            ]);
    }
}
