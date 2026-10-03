<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Tests\TestCase;

final class TimelineTest extends TestCase
{
    use RefreshDatabase;

    private UserModel $viewer;

    private UserModel $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->viewer = UserModel::factory()
            ->create();
        $this->author = UserModel::factory()
            ->create();
        Sanctum::actingAs($this->viewer);
    }

    public function test_lists_posts_newest_first_with_what_a_client_needs_to_render_them(): void
    {
        $older = $this->postAt(1, ['text' => 'older']);
        $newer = $this->postAt(2, ['text' => 'newer']);
        $this->likedBy($newer, 3);

        $this->getJson('/api/v1/posts')
            ->assertOk()
            ->assertJsonPath('data.0.id', $newer->id)
            ->assertJsonPath('data.0.likes_count', 3)
            ->assertJsonPath('data.0.author.username', $this->author->username)
            ->assertJsonPath('data.0.viewer', ['can_delete' => false, 'has_liked' => false])
            ->assertJsonPath('data.1.id', $older->id)
            ->assertJsonPath('meta', ['next_cursor' => null, 'per_page' => 20]);
    }

    public function test_the_cursor_pages_through_every_post_exactly_once(): void
    {
        $ids = array_map(fn (int $i): string => $this->postAt($i)->id, range(1, 25));

        $seen = [];
        $cursor = null;
        $pages = 0;

        do {
            $response = $this->getJson('/api/v1/posts?limit=10'.($cursor === null ? '' : '&cursor='.urlencode($cursor)))
                ->assertOk();
            $seen = [...$seen, ...array_column($response->json('data'), 'id')];
            $cursor = $response->json('meta.next_cursor');
            $pages++;
        } while ($cursor !== null);

        $this->assertSame(3, $pages);
        $this->assertSame(array_reverse($ids), $seen);
    }

    public function test_posts_published_while_scrolling_do_not_shift_the_next_page(): void
    {
        foreach (range(1, 6) as $i) {
            $this->postAt($i);
        }

        $first = $this->getJson('/api/v1/posts?limit=3');
        $this->postAt(100, ['text' => 'published meanwhile']);
        $second = $this->getJson('/api/v1/posts?limit=3&cursor='.urlencode((string) $first->json('meta.next_cursor')));

        $this->assertEmpty(
            array_intersect(array_column($first->json('data'), 'id'), array_column($second->json('data'), 'id'))
        );
        $this->assertCount(3, $second->json('data'));
        $this->assertNull($second->json('meta.next_cursor'));
    }

    public function test_rejects_invalid_page_sizes(): void
    {
        $this->getJson('/api/v1/posts?limit=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['limit']);
        $this->getJson('/api/v1/posts?limit=51')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['limit']);
    }

    public function test_search_matches_text_containing_the_query_in_any_case(): void
    {
        $match = $this->postAt(1, ['text' => 'Laravel makes queues easy']);
        $this->postAt(2, ['text' => 'Something unrelated']);

        $this->assertSame([$match->id], $this->searchIds('QUEUE'));
        $this->assertSame([$match->id], $this->searchIds('ue'));
    }

    public function test_search_tolerates_typos(): void
    {
        $match = $this->postAt(1, ['text' => 'hello world, first post']);
        $this->postAt(2, ['text' => 'goodbye moon']);

        $this->assertSame([$match->id], $this->searchIds('helo'));
        $this->assertSame([$match->id], $this->searchIds('hellp'));
        $this->assertSame([], $this->searchIds('xylophone'));
    }

    public function test_search_treats_like_wildcards_as_plain_characters(): void
    {
        $percent = $this->postAt(1, ['text' => 'a 100% match']);
        $this->postAt(2, ['text' => 'no symbols here']);

        $this->assertSame([$percent->id], $this->searchIds('%'));
        $this->assertSame([], $this->searchIds('_'));
    }

    public function test_a_page_costs_a_fixed_number_of_queries_however_many_posts_and_pictures_it_shows(): void
    {
        Storage::fake('public');
        Queue::fake();
        Sanctum::actingAs($this->author);
        foreach (range(1, 3) as $i) {
            $this->withHeader('Accept', 'application/json')
                ->post('/api/v1/posts', ['type' => 'picture', 'image' => UploadedFile::fake()->image("p{$i}.jpg")]);
        }
        foreach (range(1, 17) as $i) {
            $this->postAt($i);
        }
        Sanctum::actingAs($this->viewer);

        DB::enableQueryLog();
        $this->getJson('/api/v1/posts')
            ->assertOk()
            ->assertJsonCount(20, 'data');

        // The posts with authors, type rows and the viewer's likes; the counts the cache doesn't hold yet, one grouped
        // query per table; the images; their media files
        $this->assertCount(5, DB::getQueryLog());

        DB::flushQueryLog();
        $this->getJson('/api/v1/posts')
            ->assertOk();

        // The counts now come from the cache
        $this->assertCount(3, DB::getQueryLog());
    }

    public function test_requires_authentication(): void
    {
        $this->app->make('auth')
            ->forgetGuards();

        $this->withHeader('Authorization', 'Bearer invalid')
            ->getJson('/api/v1/posts')
            ->assertUnauthorized();
    }

    private function likedBy(PostModel $post, int $fans): void
    {
        foreach (UserModel::factory()->count($fans)->create() as $fan) {
            DB::table('likes')
                ->insert([
                    'id' => (string) Str::uuid7(),
                    'post_id' => $post->id,
                    'user_id' => $fan->id,
                    'created_at' => now(),
                ]);
        }
    }

    /**
     * A post whose id is created $offsetMilliseconds after a fixed instant, so the order is deterministic.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function postAt(int $offsetMilliseconds, array $attributes = []): PostModel
    {
        return PostModel::factory()
            ->create([
                'id' => (string) Str::uuid7(
                    CarbonImmutable::parse('2026-09-30 12:00:00')
                        ->addMilliseconds($offsetMilliseconds)
                ),
                'author_id' => $this->author->id,
                ...$attributes,
            ]);
    }

    /**
     * @return list<string>
     */
    private function searchIds(string $query): array
    {
        return array_column($this->getJson('/api/v1/posts?q='.urlencode($query))->assertOk()->json('data'), 'id');
    }
}
