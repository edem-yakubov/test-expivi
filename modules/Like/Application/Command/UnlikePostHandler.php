<?php

declare(strict_types=1);

namespace Modules\Like\Application\Command;

use Modules\Like\Application\Data\LikeStateView;
use Modules\Like\Domain\Event\PostUnliked;
use Modules\Like\Domain\Repository\LikeRepository;
use Modules\Post\Application\Contract\PostCounters;
use Modules\Post\Application\Contract\PostDirectory;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Exception\PostNotFound;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class UnlikePostHandler
{
    public function __construct(
        private LikeRepository $likes,
        private PostDirectory $posts,
        private PostCounters $counters,
        private TransactionManager $transactions,
        private EventBus $events,
        private Clock $clock,
    ) {}

    /**
     * Idempotent: unliking a post that isn't liked changes nothing. PostUnliked is published only when a like row was
     * actually removed; the Post module moves its cached count on that event, once the removal is committed (D15.1).
     *
     * @throws PostNotFound
     */
    public function handle(PostId $postId, UserId $actor): LikeStateView
    {
        $this->transactions->run(function () use ($postId, $actor): void {
            if ($this->posts->authorOf($postId) === null) {
                throw PostNotFound::create();
            }

            if ($this->likes->remove($postId, $actor)) {
                $this->events->publish(new PostUnliked($postId, $actor, $this->clock->now()));
            }
        });

        return new LikeStateView($postId->value, false, $this->counters->likes($postId));
    }
}
