<?php

declare(strict_types=1);

namespace Modules\Like\Application\Command;

use Modules\Like\Application\Data\LikeStateView;
use Modules\Like\Domain\Exception\PostNotFound;
use Modules\Like\Domain\Model\Like;
use Modules\Like\Domain\Model\LikeId;
use Modules\Like\Domain\Repository\LikeRepository;
use Modules\Post\Application\Contract\PostCounters;
use Modules\Post\Application\Contract\PostDirectory;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class LikePostHandler
{
    public function __construct(
        private LikeRepository $likes,
        private PostDirectory $posts,
        private PostCounters $counters,
        private TransactionManager $transactions,
        private Clock $clock,
    ) {}

    /**
     * Idempotent: liking an already liked post changes nothing. The counter moves only when a like row was actually
     * added, in the same transaction, so the count always equals the number of rows.
     *
     * @throws PostNotFound
     */
    public function handle(PostId $postId, UserId $actor): LikeStateView
    {
        return $this->transactions->run(function () use ($postId, $actor): LikeStateView {
            if ($this->posts->authorOf($postId) === null) {
                throw PostNotFound::create();
            }

            $added = $this->likes->add(new Like(LikeId::generate(), $postId, $actor, $this->clock->now()));
            $count = $added ? $this->counters->incrementLikes($postId) : $this->counters->likes($postId);

            return new LikeStateView($postId->value, true, $count);
        });
    }
}
