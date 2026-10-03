<?php

declare(strict_types=1);

namespace Modules\Comment\Application\Command;

use Modules\Comment\Domain\Model\Comment;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Comment\Domain\Model\CommentText;
use Modules\Comment\Domain\Repository\CommentRepository;
use Modules\Post\Application\Contract\PostDirectory;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Exception\PostNotFound;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class PlaceCommentHandler
{
    public function __construct(
        private CommentRepository $comments,
        private PostDirectory $posts,
        private TransactionManager $transactions,
        private EventBus $events,
        private Clock $clock,
    ) {}

    /**
     * Saves the comment and publishes CommentPlaced, dispatched once the comment is committed: the Post module moves
     * its cached comment count on it (D15.1), and a queued listener emails the post's author, never during this
     * request.
     *
     * @throws PostNotFound
     */
    public function handle(PostId $postId, PlaceComment $command, UserId $author): CommentId
    {
        $text = CommentText::fromString($command->text);

        return $this->transactions->run(function () use ($postId, $author, $text): CommentId {
            $postAuthor = $this->posts->authorOf($postId) ?? throw PostNotFound::create();

            $comment = Comment::place(CommentId::generate(), $postId, $author, $postAuthor, $text, $this->clock->now());

            $this->comments->save($comment);
            $this->events->publish(...$comment->releaseEvents());

            return $comment->id;
        });
    }
}
