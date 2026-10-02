<?php

declare(strict_types=1);

namespace Modules\Like\Infrastructure\Persistence;

use Illuminate\Database\DatabaseManager;
use Illuminate\Database\QueryException;
use Modules\Like\Domain\Exception\PostNotFound;
use Modules\Like\Domain\Model\Like;
use Modules\Like\Domain\Repository\LikeRepository;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class DatabaseLikeRepository implements LikeRepository
{
    private const FOREIGN_KEY_VIOLATION = '23503';

    public function __construct(private DatabaseManager $database) {}

    public function add(Like $like): bool
    {
        try {
            // INSERT ... ON CONFLICT DO NOTHING: a concurrent duplicate waits for the first insert and then
            // inserts nothing
            $inserted = $this->database->connection()
                ->table('likes')
                ->insertOrIgnore([
                    'id' => $like->id->value,
                    'post_id' => $like->postId->value,
                    'user_id' => $like->userId->value,
                    'created_at' => $like->likedAt,
                ]);
        } catch (QueryException $exception) {
            // The post was deleted between the existence check and the insert
            if ($exception->getCode() === self::FOREIGN_KEY_VIOLATION
                && str_contains($exception->getMessage(), 'likes_post_id_foreign')) {
                throw PostNotFound::create();
            }

            throw $exception;
        }

        return $inserted === 1;
    }

    public function remove(PostId $postId, UserId $userId): bool
    {
        return $this->database->connection()
            ->table('likes')
            ->where('post_id', $postId->value)
            ->where('user_id', $userId->value)
            ->delete() === 1;
    }
}
