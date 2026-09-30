<?php

declare(strict_types=1);

namespace Modules\Comment\Domain\Repository;

use Modules\Comment\Domain\Model\Comment;
use Modules\Comment\Domain\Model\CommentId;

interface CommentRepository
{
    public function save(Comment $comment): void;

    public function byId(CommentId $id): ?Comment;

    public function remove(Comment $comment): void;
}
