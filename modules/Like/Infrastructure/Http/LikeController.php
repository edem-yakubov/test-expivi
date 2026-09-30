<?php

declare(strict_types=1);

namespace Modules\Like\Infrastructure\Http;

use Modules\Like\Application\Command\LikePostHandler;
use Modules\Like\Application\Command\UnlikePostHandler;
use Modules\Like\Application\Data\LikeStateView;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Infrastructure\Http\CurrentActor;

final readonly class LikeController
{
    public function __construct(private CurrentActor $actor) {}

    /**
     * PUT /posts/{post}/like: 200, idempotent.
     */
    public function like(string $post, LikePostHandler $handler): LikeStateView
    {
        return $handler->handle(PostId::fromString($post), $this->actor->id());
    }

    /**
     * DELETE /posts/{post}/like: 200 with the new count, idempotent.
     */
    public function unlike(string $post, UnlikePostHandler $handler): LikeStateView
    {
        return $handler->handle(PostId::fromString($post), $this->actor->id());
    }
}
