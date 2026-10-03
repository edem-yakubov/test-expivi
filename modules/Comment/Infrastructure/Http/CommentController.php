<?php

declare(strict_types=1);

namespace Modules\Comment\Infrastructure\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Comment\Application\Command\DeleteCommentHandler;
use Modules\Comment\Application\Command\PlaceComment;
use Modules\Comment\Application\Command\PlaceCommentHandler;
use Modules\Comment\Application\Query\CommentQueries;
use Modules\Comment\Application\View\CommentView;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Shared\Application\Query\PageRequest;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Infrastructure\Http\CurrentActor;

final readonly class CommentController
{
    public function __construct(
        private CurrentActor $actor,
        private CommentQueries $queries,
    ) {}

    /**
     * GET /posts/{post}/comments: oldest first, cursor-paginated.
     */
    public function index(string $post, PageRequest $page): JsonResponse
    {
        return response()
            ->json($this->queries->forPost(PostId::fromString($post), $page, $this->actor->id())->toArray());
    }

    /**
     * POST /posts/{post}/comments: 201 with the comment.
     */
    public function store(string $post, PlaceComment $command, PlaceCommentHandler $handler): CommentView
    {
        $author = $this->actor->id();

        return $this->queries->one($handler->handle(PostId::fromString($post), $command, $author), $author);
    }

    /**
     * DELETE /comments/{comment}: 204; only the author may delete.
     */
    public function destroy(string $comment, DeleteCommentHandler $handler): Response
    {
        $handler->handle(CommentId::fromString($comment), $this->actor->id());

        return response()
            ->noContent();
    }

    /**
     * GET /users/{user}/comments: the user's comments, newest first.
     */
    public function byUser(string $user, PageRequest $page): JsonResponse
    {
        return response()
            ->json($this->queries->byAuthor(UserId::fromString($user), $page, $this->actor->id())->toArray());
    }
}
