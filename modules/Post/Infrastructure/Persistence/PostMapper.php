<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence;

use LogicException;
use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Model\PostText;
use Modules\Post\Domain\Model\PostType;
use Modules\Post\Domain\Model\TextContent;
use Modules\Post\Domain\Model\VideoContent;
use Modules\Post\Domain\Model\VideoProvider;
use Modules\Post\Domain\Model\VideoUrl;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use UnexpectedValueException;

/**
 * Maps between the Post aggregate and its class-table-inheritance rows: posts plus one row in the type's table.
 */
final class PostMapper
{
    public static function toDomain(PostModel $model): Post
    {
        $text = $model->text === null ? null : PostText::fromString($model->text);

        $content = match (PostType::from($model->type)) {
            PostType::Text => new TextContent($text ?? throw new UnexpectedValueException("Text post {$model->id} has no text.")),
            PostType::Video => new VideoContent(self::videoOf($model), $text),
            PostType::Picture => throw new LogicException('Picture posts are not supported yet.'),
        };

        return Post::reconstitute(
            PostId::fromString($model->id),
            UserId::fromString($model->author_id),
            $content,
            $model->created_at->toDateTimeImmutable(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function toPostAttributes(Post $post): array
    {
        return [
            'id' => $post->id->value,
            'author_id' => $post->authorId->value,
            'type' => $post->type()->value,
            'text' => $post->content->text()?->value,
            'created_at' => $post->publishedAt,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function toVideoAttributes(VideoContent $content): array
    {
        return [
            'url' => $content->video->value,
            'provider' => $content->video->provider?->value,
        ];
    }

    private static function videoOf(PostModel $model): VideoUrl
    {
        $video = $model->video ?? throw new UnexpectedValueException("Video post {$model->id} has no video row.");

        return VideoUrl::reconstitute($video->url, $video->provider === null ? null : VideoProvider::from($video->provider));
    }
}
