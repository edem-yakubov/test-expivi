<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Identity\Infrastructure\Persistence\UserModel;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class CreatePostTest extends TestCase
{
    use RefreshDatabase;

    private UserModel $author;

    protected function setUp(): void
    {
        parent::setUp();

        $this->author = UserModel::factory()
            ->create();
        Sanctum::actingAs($this->author);
    }

    public function test_publishes_a_text_post_with_its_author(): void
    {
        $response = $this->postJson('/api/v1/posts', ['type' => 'text', 'text' => 'Hello, world!'])
            ->assertCreated()
            ->assertJsonPath('data.type', 'text')
            ->assertJsonPath('data.text', 'Hello, world!')
            ->assertJsonPath('data.author', [
                'id' => $this->author->id,
                'name' => $this->author->name,
                'username' => $this->author->username,
                'avatar' => null,
            ])
            ->assertJsonPath('data.video', null)
            ->assertJsonPath('data.viewer.can_delete', true);

        $this->assertDatabaseHas(
            'posts',
            ['id' => $response->json('data.id'), 'author_id' => $this->author->id, 'type' => 'text']
        );
    }

    public function test_publishes_a_video_post_with_a_caption_and_the_detected_provider(): void
    {
        $this->postJson(
            '/api/v1/posts',
            ['type' => 'video', 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'text' => 'A classic']
        )
            ->assertCreated()
            ->assertJsonPath('data.type', 'video')
            ->assertJsonPath('data.text', 'A classic')
            ->assertJsonPath(
                'data.video',
                ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'provider' => 'youtube']
            );
    }

    public function test_publishes_a_video_post_sent_from_the_docs_form(): void
    {
        // The form on /docs sends every type as multipart/form-data, with the fields it doesn't use left empty
        $this->withHeader('Accept', 'application/json')
            ->post(
                '/api/v1/posts',
                ['type' => 'video', 'image' => '', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'text' => '']
            )
            ->assertCreated()
            ->assertJsonPath('data.type', 'video')
            ->assertJsonPath('data.text', null)
            ->assertJsonPath('data.video', ['url' => 'https://youtu.be/dQw4w9WgXcQ', 'provider' => 'youtube']);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidPosts(): array
    {
        return [
            'no type' => [['text' => 'Hi'], 'type', 'validation-failed'],
            'unknown type' => [['type' => 'audio', 'text' => 'Hi'], 'type', 'validation-failed'],
            'text post without text' => [['type' => 'text'], 'text', 'validation-failed'],
            'text too long' => [['type' => 'text', 'text' => str_repeat('a', 281)], 'text', 'validation-failed'],
            'video post without url' => [['type' => 'video', 'text' => 'Hi'], 'video_url', 'validation-failed'],
            'plain http video' => [
                ['type' => 'video', 'video_url' => 'http://youtu.be/x'],
                'video_url',
                'validation-failed',
            ],
            'video url on a text post' => [
                ['type' => 'text', 'text' => 'Hi', 'video_url' => 'https://youtu.be/x'],
                'video_url',
                'validation-failed',
            ],
            'video from another site' => [
                ['type' => 'video', 'video_url' => 'https://example.com/v.mp4'],
                'video_url',
                'invalid-video-url',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    #[DataProvider('invalidPosts')]
    public function test_rejects_invalid_posts_with_a_field_error(array $payload, string $field, string $problem): void
    {
        $this->postJson('/api/v1/posts', $payload)
            ->assertUnprocessable()
            ->assertJsonPath('type', "/problems/{$problem}")
            ->assertJsonValidationErrors([$field]);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_the_video_url_rule_messages_are_readable(): void
    {
        $this->postJson('/api/v1/posts', ['type' => 'text', 'text' => 'Hi', 'video_url' => 'https://youtu.be/x'])
            ->assertJsonPath('errors.video_url.0', 'Only video posts can have a video URL.');
    }

    public function test_requires_authentication(): void
    {
        $this->app->make('auth')
            ->forgetGuards();

        $this->withHeader('Authorization', 'Bearer not-a-token')
            ->postJson('/api/v1/posts', ['type' => 'text', 'text' => 'Hi'])
            ->assertUnauthorized();
    }
}
