<?php

declare(strict_types=1);

namespace Modules\Comment\Application\Command;

use Modules\Comment\Application\Port\NewCommentNotice;
use Modules\Comment\Application\Port\PostAuthorNotifier;
use Modules\Comment\Domain\Event\CommentPlaced;
use Modules\Comment\Domain\Repository\CommentRepository;
use Modules\Identity\Application\Contract\UserDirectory;

/**
 * Tells a post's author about a new comment. Runs in a queued job after the comment has been committed.
 */
final readonly class NotifyPostAuthorHandler
{
    public function __construct(
        private CommentRepository $comments,
        private UserDirectory $users,
        private PostAuthorNotifier $notifier,
    ) {}

    public function handle(CommentPlaced $event): void
    {
        // Nobody needs an email about their own comment
        if ($event->isOnOwnPost()) {
            return;
        }

        // Deleted before the job ran: nothing left to tell
        $comment = $this->comments->byId($event->commentId);
        $recipient = $this->users->find($event->postAuthorId);
        $commenter = $this->users->find($event->commenterId);

        if ($comment === null || $recipient === null || $commenter === null) {
            return;
        }

        $this->notifier->newComment(new NewCommentNotice(
            recipientEmail: $recipient->email,
            recipientName: $recipient->name,
            commenterName: $commenter->name,
            commenterUsername: $commenter->username,
            commentText: $comment->text->value,
            postId: $event->postId->value,
        ));
    }
}
