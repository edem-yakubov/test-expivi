<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence;

use Modules\Post\Domain\Model\PictureContent;
use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Model\VideoContent;
use Modules\Post\Domain\Repository\PostRepository;
use Modules\Shared\Domain\Model\PostId;

final readonly class EloquentPostRepository implements PostRepository
{
    public function save(Post $post): void
    {
        $model = PostModel::query()
            ->find($post->id->value) ?? new PostModel;
        $model->fill(PostMapper::toPostAttributes($post))
            ->save();

        if ($post->content instanceof VideoContent) {
            PostVideoModel::query()
                ->updateOrCreate(['post_id' => $post->id->value], PostMapper::toVideoAttributes($post->content));
        }

        if ($post->content instanceof PictureContent) {
            PostPictureModel::query()
                ->updateOrCreate(['post_id' => $post->id->value], PostMapper::toPictureAttributes($post->content));
        }
    }

    public function byId(PostId $id): ?Post
    {
        $model = PostModel::query()
            ->with(['video', 'picture'])
            ->find($id->value);

        return $model === null ? null : PostMapper::toDomain($model);
    }

    public function remove(Post $post): void
    {
        // Type rows, likes and comments go with it through ON DELETE CASCADE
        PostModel::query()
            ->whereKey($post->id->value)
            ->delete();
    }

    public function lockForDeletion(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return array_values(PostModel::query()
            ->with(['video', 'picture'])
            ->whereKey(array_map(fn (PostId $id): string => $id->value, $ids))
            ->lockForUpdate()
            ->get()
            ->map(fn (PostModel $model): Post => PostMapper::toDomain($model))
            ->all());
    }

    public function removeMany(array $posts): void
    {
        if ($posts !== []) {
            PostModel::query()
                ->whereKey(array_map(fn (Post $post): string => $post->id->value, $posts))
                ->delete();
        }
    }
}
