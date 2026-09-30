<?php

declare(strict_types=1);

namespace Modules\Comment\Application\Query;

use Modules\Comment\Application\Data\CommentPage;
use Modules\Comment\Application\Data\CommentView;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

interface CommentReadModel
{
    public function find(CommentId $commentId, UserId $viewer): ?CommentView;

    /**
     * A post's comments, oldest first (conversation order), keyset-paginated.
     */
    public function forPost(PostId $postId, ?string $cursor, int $limit, UserId $viewer): CommentPage;

    /**
     * A user's comments across all posts, newest first, keyset-paginated.
     */
    public function byAuthor(UserId $author, ?string $cursor, int $limit, UserId $viewer): CommentPage;
}
