<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Post\Domain\Model\AllowedVideoHosts;
use Modules\Post\Domain\Model\PostType;
use Modules\Post\Domain\Model\VideoUrl;
use Modules\Post\Infrastructure\Persistence\PostModel;
use Modules\Post\Infrastructure\Persistence\PostVideoModel;
use Modules\Shared\Domain\Model\PostId;

/**
 * Pass the author explicitly (['author_id' => $user->id]): users belong to the Identity module.
 *
 * @extends Factory<PostModel>
 */
final class PostModelFactory extends Factory
{
    protected $model = PostModel::class;

    public function definition(): array
    {
        return [
            'id' => PostId::generate()->value,
            'type' => PostType::Text->value,
            'text' => fake()
                ->realText(120),
        ];
    }

    public function video(string $url = 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', ?string $caption = null): self
    {
        return $this
            ->state(['type' => PostType::Video->value, 'text' => $caption])
            ->afterCreating(fn (PostModel $post) => PostVideoModel::query()->create([
                'post_id' => $post->id,
                'url' => $url,
                'provider' => VideoUrl::fromString($url, new AllowedVideoHosts([]))->provider?->value,
            ]));
    }
}
