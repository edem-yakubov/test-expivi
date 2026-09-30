<?php

declare(strict_types=1);

namespace Modules\Comment\Tests\Doubles;

use Modules\Comment\Domain\Model\Comment;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Comment\Domain\Repository\CommentRepository;

final class InMemoryCommentRepository implements CommentRepository
{
    /** @var array<string, Comment> */
    private array $comments = [];

    public function save(Comment $comment): void
    {
        $this->comments[$comment->id->value] = $comment;
    }

    public function byId(CommentId $id): ?Comment
    {
        return $this->comments[$id->value] ?? null;
    }

    public function remove(Comment $comment): void
    {
        unset($this->comments[$comment->id->value]);
    }
}
