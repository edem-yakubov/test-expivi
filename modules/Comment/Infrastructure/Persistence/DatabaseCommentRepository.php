<?php

declare(strict_types=1);

namespace Modules\Comment\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\DatabaseManager;
use Modules\Comment\Domain\Model\Comment;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Comment\Domain\Model\CommentText;
use Modules\Comment\Domain\Repository\CommentRepository;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use stdClass;

final readonly class DatabaseCommentRepository implements CommentRepository
{
    public function __construct(private DatabaseManager $database) {}

    public function save(Comment $comment): void
    {
        $this->database->connection()
            ->table('comments')
            ->upsert([
                'id' => $comment->id->value,
                'post_id' => $comment->postId->value,
                'author_id' => $comment->authorId->value,
                'text' => $comment->text->value,
                'created_at' => $comment->placedAt,
                'updated_at' => $comment->placedAt,
            ], ['id'], ['text', 'updated_at']);
    }

    public function byId(CommentId $id): ?Comment
    {
        $row = $this->database->connection()
            ->table('comments')
            ->where('id', $id->value)
            ->first();

        return $row instanceof stdClass ? Comment::reconstitute(
            CommentId::fromString($row->id),
            PostId::fromString($row->post_id),
            UserId::fromString($row->author_id),
            CommentText::fromString($row->text),
            CarbonImmutable::parse($row->created_at),
        ) : null;
    }

    public function remove(Comment $comment): void
    {
        $this->database->connection()
            ->table('comments')
            ->where('id', $comment->id->value)
            ->delete();
    }
}
