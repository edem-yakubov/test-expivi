<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Listener;

use Modules\Comment\Domain\Event\CommentDeleted;
use Modules\Comment\Domain\Event\CommentPlaced;
use Modules\Like\Domain\Event\PostLiked;
use Modules\Like\Domain\Event\PostUnliked;
use Modules\Post\Domain\Event\PostDeleted;
use Modules\Post\Infrastructure\Cache\CachePostCounters;

/**
 * Moves a post's cached like and comment counts when the Like and Comment modules report a change (D15.1). Those
 * modules only publish what happened; the counts are the Post module's own business. Runs synchronously once the
 * change has committed (the event bus dispatches after commit), so a rolled-back change is never counted.
 */
final readonly class KeepPostCounters
{
    public function __construct(private CachePostCounters $counters) {}

    public function liked(PostLiked $event): void
    {
        $this->counters->incrementLikes($event->postId);
    }

    public function unliked(PostUnliked $event): void
    {
        $this->counters->decrementLikes($event->postId);
    }

    public function commented(CommentPlaced $event): void
    {
        $this->counters->incrementComments($event->postId);
    }

    public function commentDeleted(CommentDeleted $event): void
    {
        $this->counters->decrementComments($event->postId);
    }

    public function postDeleted(PostDeleted $event): void
    {
        $this->counters->forget($event->postId);
    }
}
