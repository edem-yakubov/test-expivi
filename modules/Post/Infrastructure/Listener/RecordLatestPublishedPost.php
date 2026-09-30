<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Listener;

use Modules\Post\Application\Port\LatestPostTracker;
use Modules\Post\Domain\Event\PostPublished;

/**
 * Runs synchronously once the post's transaction has committed (the event bus dispatches after commit).
 */
final readonly class RecordLatestPublishedPost
{
    public function __construct(private LatestPostTracker $latest) {}

    public function handle(PostPublished $event): void
    {
        $this->latest->record($event->postId);
    }
}
