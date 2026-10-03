<?php

declare(strict_types=1);

namespace Modules\Like\Infrastructure\Persistence;

use Illuminate\Database\QueryException;
use Modules\Like\Domain\Model\Like;
use Modules\Like\Domain\Repository\LikeRepository;
use Modules\Shared\Domain\Exception\PostNotFound;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class EloquentLikeRepository implements LikeRepository
{
    private const FOREIGN_KEY_VIOLATION = '23503';

    public function add(Like $like): bool
    {
        try {
            $inserted = LikeModel::query()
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
        return LikeModel::query()
            ->where('post_id', $postId->value)
            ->where('user_id', $userId->value)
            ->delete() === 1;
    }
}
