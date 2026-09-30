<?php

declare(strict_types=1);

namespace Modules\Like\Application\Command;

use Modules\Like\Application\Data\LikeStateView;
use Modules\Like\Domain\Exception\PostNotFound;
use Modules\Like\Domain\Repository\LikeRepository;
use Modules\Post\Application\Contract\PostCounters;
use Modules\Post\Application\Contract\PostDirectory;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class UnlikePostHandler
{
    public function __construct(
        private LikeRepository $likes,
        private PostDirectory $posts,
        private PostCounters $counters,
        private TransactionManager $transactions,
    ) {}

    /**
     * Idempotent: unliking a post that isn't liked changes nothing.
     *
     * @throws PostNotFound
     */
    public function handle(PostId $postId, UserId $actor): LikeStateView
    {
        return $this->transactions->run(function () use ($postId, $actor): LikeStateView {
            if ($this->posts->authorOf($postId) === null) {
                throw PostNotFound::create();
            }

            $removed = $this->likes->remove($postId, $actor);
            $count = $removed ? $this->counters->decrementLikes($postId) : $this->counters->likes($postId);

            return new LikeStateView($postId->value, false, $count);
        });
    }
}
