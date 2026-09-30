<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Http;

use Illuminate\Http\Response;
use Modules\Post\Application\Command\CreatePost;
use Modules\Post\Application\Command\CreatePostHandler;
use Modules\Post\Application\Command\DeletePostHandler;
use Modules\Post\Application\Data\PostView;
use Modules\Post\Application\Query\GetPostHandler;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Infrastructure\Http\CurrentActor;

final readonly class PostController
{
    public function __construct(private CurrentActor $actor) {}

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
     * DELETE /posts/{post}: 204; only the author may delete.
     */
    public function destroy(string $post, DeletePostHandler $handler): Response
    {
        $handler->handle(PostId::fromString($post), $this->actor->id());

        return response()->noContent();
    }
}
