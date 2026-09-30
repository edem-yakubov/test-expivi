<?php

declare(strict_types=1);

namespace Modules\Like\Tests\Doubles;

use Modules\Like\Domain\Model\Like;
use Modules\Like\Domain\Repository\LikeRepository;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final class InMemoryLikeRepository implements LikeRepository
{
    /** @var array<string, Like> */
    private array $likes = [];

    public function add(Like $like): bool
    {
        $key = $like->postId->value.'|'.$like->userId->value;

        if (isset($this->likes[$key])) {
            return false;
        }

        $this->likes[$key] = $like;

        return true;
    }

    public function remove(PostId $postId, UserId $userId): bool
    {
        $key = $postId->value.'|'.$userId->value;

        if (! isset($this->likes[$key])) {
            return false;
        }

        unset($this->likes[$key]);

        return true;
    }
}
