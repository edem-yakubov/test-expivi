<?php

declare(strict_types=1);

namespace Modules\Comment\Application\Command;

use Modules\Comment\Domain\Exception\CommentNotFound;
use Modules\Comment\Domain\Exception\NotCommentAuthor;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Comment\Domain\Repository\CommentRepository;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\UserId;

final readonly class DeleteCommentHandler
{
    public function __construct(
        private CommentRepository $comments,
        private TransactionManager $transactions,
        private EventBus $events,
        private Clock $clock,
    ) {}

    /**
     * Only the author may delete a comment. Publishes CommentDeleted, on which the Post module moves its cached
     * comment count once the deletion is committed (D15.1).
     *
     * @throws CommentNotFound|NotCommentAuthor
     */
    public function handle(CommentId $commentId, UserId $actor): void
    {
        $this->transactions->run(function () use ($commentId, $actor): void {
            $comment = $this->comments->byId($commentId) ?? throw CommentNotFound::create();

            $comment->delete($actor, $this->clock->now());

            $this->comments->remove($comment);
            $this->events->publish(...$comment->releaseEvents());
        });
    }
}
