<?php

declare(strict_types=1);

namespace Modules\Comment\Infrastructure\Listener;

use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Comment\Application\Command\NotifyPostAuthorHandler;
use Modules\Comment\Domain\Event\CommentPlaced;

/**
 * Queued: the commenter's request only pushes a job, the email is sent by the queue worker. The event reaches the
 * listener only after the comment committed (the event bus dispatches after commit).
 */
final class SendNewCommentNotification implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(private readonly NotifyPostAuthorHandler $handler) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [10, 60];
    }

    public function handle(CommentPlaced $event): void
    {
        $this->handler->handle($event);
    }
}
