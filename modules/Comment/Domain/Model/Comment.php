<?php

declare(strict_types=1);

namespace Modules\Comment\Domain\Model;

use DateTimeImmutable;
use Modules\Comment\Domain\Event\CommentDeleted;
use Modules\Comment\Domain\Event\CommentPlaced;
use Modules\Comment\Domain\Exception\NotCommentAuthor;
use Modules\Shared\Domain\Model\AggregateRoot;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final class Comment extends AggregateRoot
{
    private function __construct(
        public readonly CommentId $id,
        public readonly PostId $postId,
        public readonly UserId $authorId,
        public readonly CommentText $text,
        public readonly DateTimeImmutable $placedAt,
    ) {}

    /**
     * @param  UserId  $postAuthor  who wrote the post, carried by the event so the notification knows whom to tell
     */
    public static function place(
        CommentId $id,
        PostId $postId,
        UserId $author,
        UserId $postAuthor,
        CommentText $text,
        DateTimeImmutable $now
    ): self {
        $comment = new self($id, $postId, $author, $text, $now);
        $comment->recordThat(new CommentPlaced($id, $postId, $author, $postAuthor, $now));

        return $comment;
    }

    public static function reconstitute(
        CommentId $id,
        PostId $postId,
        UserId $author,
        CommentText $text,
        DateTimeImmutable $placedAt
    ): self {
        return new self($id, $postId, $author, $text, $placedAt);
    }

    /**
     * Only the author may delete a comment.
     *
     * @throws NotCommentAuthor
     */
    public function delete(UserId $actor, DateTimeImmutable $now): void
    {
        if (! $this->authorId->equals($actor)) {
            throw NotCommentAuthor::create();
        }

        $this->recordThat(new CommentDeleted($this->id, $this->postId, $now));
    }
}
