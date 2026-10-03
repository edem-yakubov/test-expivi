<?php

declare(strict_types=1);

namespace Modules\Like\Application\Command;

use Modules\Like\Application\Data\LikeStateView;
use Modules\Like\Domain\Event\PostLiked;
use Modules\Like\Domain\Model\Like;
use Modules\Like\Domain\Model\LikeId;
use Modules\Like\Domain\Repository\LikeRepository;
use Modules\Post\Application\Contract\PostCounters;
use Modules\Post\Application\Contract\PostDirectory;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Exception\PostNotFound;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class LikePostHandler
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
     * Idempotent: liking an already liked post changes nothing. PostLiked is published only when a like row was
     * actually added; the Post module moves its cached count on that event, once the like is committed (D15.1), so
     * the count read here already includes it.
     *
     * @throws PostNotFound
     */
    public function handle(PostId $postId, UserId $actor): LikeStateView
    {
        $this->transactions->run(function () use ($postId, $actor): void {
            if ($this->posts->authorOf($postId) === null) {
                throw PostNotFound::create();
            }

            $now = $this->clock->now();

            if ($this->likes->add(new Like(LikeId::generate(), $postId, $actor, $now))) {
                $this->events->publish(new PostLiked($postId, $actor, $now));
            }
        });

        return new LikeStateView($postId->value, true, $this->counters->likes($postId));
    }
}
