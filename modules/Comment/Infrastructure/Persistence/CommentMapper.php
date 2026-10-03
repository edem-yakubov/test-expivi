<?php

declare(strict_types=1);

namespace Modules\Comment\Infrastructure\Persistence;

use Modules\Comment\Domain\Model\Comment;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Comment\Domain\Model\CommentText;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

/**
 * Maps between the Comment aggregate and its comments row.
 */
final class CommentMapper
{
    public static function toDomain(CommentModel $model): Comment
    {
        return Comment::reconstitute(
            CommentId::fromString($model->id),
            PostId::fromString($model->post_id),
            UserId::fromString($model->author_id),
            CommentText::fromString($model->text),
            $model->created_at->toDateTimeImmutable(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public static function toAttributes(Comment $comment): array
    {
        return [
            'id' => $comment->id->value,
            'post_id' => $comment->postId->value,
            'author_id' => $comment->authorId->value,
            'text' => $comment->text->value,
            'created_at' => $comment->placedAt,
            'updated_at' => $comment->placedAt,
        ];
    }
}
