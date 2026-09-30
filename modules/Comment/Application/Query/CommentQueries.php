<?php

declare(strict_types=1);

namespace Modules\Comment\Application\Query;

use Modules\Comment\Application\Data\CommentPage;
use Modules\Comment\Application\Data\CommentView;
use Modules\Comment\Domain\Exception\CommentNotFound;
use Modules\Comment\Domain\Exception\PostNotFound;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Post\Application\Contract\PostDirectory;
use Modules\Shared\Application\Data\PageRequest;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class CommentQueries
{
    public function __construct(
        private CommentReadModel $comments,
        private PostDirectory $posts,
    ) {}

    /**
     * @throws CommentNotFound
     */
    public function one(CommentId $commentId, UserId $viewer): CommentView
    {
        return $this->comments->find($commentId, $viewer) ?? throw CommentNotFound::create();
    }

    /**
     * @throws PostNotFound
     */
    public function forPost(PostId $postId, PageRequest $page, UserId $viewer): CommentPage
    {
        if ($this->posts->authorOf($postId) === null) {
            throw PostNotFound::create();
        }

        return $this->comments->forPost($postId, $page->cursor, $page->limit, $viewer);
    }

    public function byAuthor(UserId $author, PageRequest $page, UserId $viewer): CommentPage
    {
        return $this->comments->byAuthor($author, $page->cursor, $page->limit, $viewer);
    }
}
