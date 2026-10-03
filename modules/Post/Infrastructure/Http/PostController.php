<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Post\Application\Command\BulkDeletePosts;
use Modules\Post\Application\Command\BulkDeletePostsHandler;
use Modules\Post\Application\Command\CreatePost;
use Modules\Post\Application\Command\CreatePostHandler;
use Modules\Post\Application\Command\DeletePostHandler;
use Modules\Post\Application\Query\GetPostHandler;
use Modules\Post\Application\Query\GetTimelineHandler;
use Modules\Post\Application\Query\Poll;
use Modules\Post\Application\Query\PollNewPostsHandler;
use Modules\Post\Application\Query\ProfilePostsHandler;
use Modules\Post\Application\Query\Timeline;
use Modules\Post\Application\View\PollResult;
use Modules\Post\Application\View\PostPage;
use Modules\Post\Application\View\PostView;
use Modules\Shared\Application\Query\PageRequest;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use Modules\Shared\Infrastructure\Http\CurrentActor;

final readonly class PostController
{
    public function __construct(private CurrentActor $actor) {}

    /**
     * GET /posts: the timeline, newest first, cursor-paginated, optionally searched.
     */
    public function index(Timeline $query, GetTimelineHandler $handler): JsonResponse
    {
        return $this->page($handler->handle($query, $this->actor->id()));
    }

    /**
     * GET /posts/poll: posts published since the client's newest one.
     */
    public function poll(Poll $query, PollNewPostsHandler $handler): JsonResponse
    {
        return $this->page($handler->handle($query, $this->actor->id()));
    }

    /**
     * GET /users/{user}/posts: the user's posts, newest first.
     */
    public function byUser(string $user, PageRequest $page, ProfilePostsHandler $handler): JsonResponse
    {
        return $this->page($handler->writtenBy(UserId::fromString($user), $page, $this->actor->id()));
    }

    /**
     * GET /users/{user}/liked-posts: posts the user liked, most recently liked first.
     */
    public function likedByUser(string $user, PageRequest $page, ProfilePostsHandler $handler): JsonResponse
    {
        return $this->page($handler->likedBy(UserId::fromString($user), $page, $this->actor->id()));
    }

    /**
     * POST /posts: 201 with the new post.
     */
    public function store(CreatePost $command, CreatePostHandler $create, GetPostHandler $get): PostView
    {
        $author = $this->actor->id();

        return $get->handle($create->handle($command, $author), $author);
    }

    /**
     * GET /posts/{post}
     */
    public function show(string $post, GetPostHandler $handler): PostView
    {
        return $handler->handle(PostId::fromString($post), $this->actor->id());
    }

    /**
     * POST /posts/bulk-delete: 200 with the outcome per id. POST, not DELETE, because many clients and proxies drop
     * the body of a DELETE request; and 200, not 201, since nothing is created.
     */
    public function bulkDestroy(BulkDeletePosts $command, BulkDeletePostsHandler $handler): JsonResponse
    {
        return response()
            ->json(['data' => $handler->handle($command, $this->actor->id())->toArray()]);
    }

    /**
     * DELETE /posts/{post}: 204; only the author may delete.
     */
    public function destroy(string $post, DeletePostHandler $handler): Response
    {
        $handler->handle(PostId::fromString($post), $this->actor->id());

        return response()
            ->noContent();
    }

    /**
     * Pages already carry their own "data" and "meta" keys. toArray() leaves them as they are, whereas a Data response
     * would wrap the nested post list in another "data" key.
     */
    private function page(PostPage|PollResult $page): JsonResponse
    {
        return response()
            ->json($page->toArray());
    }
}
