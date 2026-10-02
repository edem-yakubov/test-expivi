<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Tests\TestCase;

final class PollTest extends TestCase
{
    use RefreshDatabase;

    private UserModel $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = UserModel::factory()
            ->create();
        Sanctum::actingAs(UserModel::factory()->create());
    }

    public function test_returns_only_posts_newer_than_the_clients_newest_newest_first(): void
    {
        $known = $this->postAt(0);
        $first = $this->postAt(10_000);
        $second = $this->postAt(20_000);

        $this->getJson("/api/v1/posts/poll?after={$known->id}")
            ->assertOk()
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.1.id', $first->id)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.has_more', false)
            ->assertJsonPath('meta.next_after', $second->id);
    }

    public function test_when_nothing_was_published_the_cache_answers_without_querying_the_database(): void
    {
        $id = (string) $this->postJson('/api/v1/posts', ['type' => 'text', 'text' => 'latest'])
            ->json('data.id');

        DB::enableQueryLog();
        $this->getJson("/api/v1/posts/poll?after={$id}")
            ->assertOk()
            ->assertExactJson(['data' => [], 'meta' => ['next_after' => $id, 'has_more' => false]]);

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_a_post_that_committed_after_a_newer_one_is_not_missed(): void
    {
        // A's id is taken first, but B's transaction commits first; the client already saw B
        $idOfA = (string) Str::uuid7(CarbonImmutable::parse('2026-09-30 12:00:00'));
        $b = $this->postAt(300);
        $a = PostModel::factory()
            ->create(['id' => $idOfA, 'author_id' => $this->author->id]);

        $this->getJson("/api/v1/posts/poll?after={$b->id}")
            ->assertOk()
            ->assertJsonPath('data.0.id', $a->id)
            ->assertJsonCount(1, 'data');
    }

    public function test_more_new_posts_than_one_poll_returns_are_reported(): void
    {
        $known = $this->postAt(0);
        foreach (range(1, 51) as $i) {
            $this->postAt($i * 5_000);
        }

        $this->getJson("/api/v1/posts/poll?after={$known->id}")
            ->assertOk()
            ->assertJsonCount(50, 'data')
            ->assertJsonPath('meta.has_more', true);
    }

    public function test_without_after_returns_the_newest_posts(): void
    {
        $post = $this->postAt(0);

        $this->getJson('/api/v1/posts/poll')
            ->assertOk()
            ->assertJsonPath('data.0.id', $post->id);
    }

    public function test_rejects_an_after_that_is_not_a_uuid(): void
    {
        $this->getJson('/api/v1/posts/poll?after=yesterday')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['after']);
    }

    public function test_requires_authentication(): void
    {
        $this->app->make('auth')
            ->forgetGuards();

        $this->withHeader('Authorization', 'Bearer invalid')
            ->getJson('/api/v1/posts/poll')
            ->assertUnauthorized();
    }

    private function postAt(int $offsetMilliseconds): PostModel
    {
        return PostModel::factory()
            ->create([
                'id' => (string) Str::uuid7(
                    CarbonImmutable::parse('2026-09-30 12:00:00')
                        ->addMilliseconds($offsetMilliseconds)
                ),
                'author_id' => $this->author->id,
            ]);
    }
}
