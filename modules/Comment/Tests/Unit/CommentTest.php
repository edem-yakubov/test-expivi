<?php

declare(strict_types=1);

namespace Modules\Comment\Tests\Unit;

use DateTimeImmutable;
use Modules\Comment\Domain\Event\CommentDeleted;
use Modules\Comment\Domain\Event\CommentPlaced;
use Modules\Comment\Domain\Exception\InvalidCommentText;
use Modules\Comment\Domain\Exception\NotCommentAuthor;
use Modules\Comment\Domain\Model\Comment;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Comment\Domain\Model\CommentText;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use PHPUnit\Framework\TestCase;

final class CommentTest extends TestCase
{
    public function test_text_is_trimmed_and_limited_to_500_characters(): void
    {
        $this->assertSame('Nice!', CommentText::fromString('  Nice! ')->value);
        $this->assertSame(500, mb_strlen(CommentText::fromString(str_repeat('é', 500))->value));

        $this->expectException(InvalidCommentText::class);
        CommentText::fromString(str_repeat('a', 501));
    }

    public function test_blank_text_is_rejected(): void
    {
        $this->expectException(InvalidCommentText::class);

        CommentText::fromString("  \n ");
    }

    public function test_placing_a_comment_records_who_wrote_the_post(): void
    {
        $commenter = UserId::generate();
        $postAuthor = UserId::generate();

        $comment = Comment::place(
            CommentId::generate(),
            PostId::generate(),
            $commenter,
            $postAuthor,
            CommentText::fromString('Hi'),
            new DateTimeImmutable
        );

        $event = $comment->releaseEvents()[0];
        $this->assertInstanceOf(CommentPlaced::class, $event);
        $this->assertTrue($event->postAuthorId->equals($postAuthor));
        $this->assertFalse($event->isOnOwnPost());
    }

    public function test_only_the_author_can_delete_a_comment(): void
    {
        $author = UserId::generate();
        $comment = Comment::reconstitute(
            CommentId::generate(),
            PostId::generate(),
            $author,
            CommentText::fromString('Hi'),
            new DateTimeImmutable
        );

        try {
            $comment->delete(UserId::generate(), new DateTimeImmutable);
            $this->fail('Expected NotCommentAuthor.');
        } catch (NotCommentAuthor) {
            $this->assertSame([], $comment->releaseEvents());
        }

        $comment->delete($author, new DateTimeImmutable);
        $this->assertInstanceOf(CommentDeleted::class, $comment->releaseEvents()[0]);
    }
}
