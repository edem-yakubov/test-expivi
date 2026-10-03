<?php

declare(strict_types=1);

namespace Modules\Comment\Infrastructure\Persistence;

use Modules\Comment\Domain\Model\Comment;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Comment\Domain\Repository\CommentRepository;

final readonly class EloquentCommentRepository implements CommentRepository
{
    public function save(Comment $comment): void
    {
        // A comment never changes after it is placed, so saving one is always an insert
        CommentModel::query()
            ->create(CommentMapper::toAttributes($comment));
    }

    public function byId(CommentId $id): ?Comment
    {
        $model = CommentModel::query()
            ->find($id->value);

        return $model === null ? null : CommentMapper::toDomain($model);
    }

    public function remove(Comment $comment): void
    {
        CommentModel::query()
            ->whereKey($comment->id->value)
            ->delete();
    }
}
