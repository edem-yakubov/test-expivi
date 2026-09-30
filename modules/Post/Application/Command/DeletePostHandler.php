<?php

declare(strict_types=1);

namespace Modules\Post\Application\Command;

use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Contract\ImageOwner;
use Modules\Post\Domain\Exception\NotPostAuthor;
use Modules\Post\Domain\Exception\PostNotFound;
use Modules\Post\Domain\Model\PictureContent;
use Modules\Post\Domain\Repository\PostRepository;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class DeletePostHandler
{
    public function __construct(
        private PostRepository $posts,
        private TransactionManager $transactions,
        private EventBus $events,
        private Clock $clock,
        private ImageLibrary $images,
    ) {}

    /**
     * Deletes the post and what belongs to it. Rows go in this transaction (cascading); a picture's files are removed
     * by a queued, retried job that is dispatched only after the commit, so a rolled-back deletion never loses files.
     *
     * @throws PostNotFound|NotPostAuthor
     */
    public function handle(PostId $postId, UserId $actor): void
    {
        $this->transactions->run(function () use ($postId, $actor): void {
            $post = $this->posts->byId($postId) ?? throw PostNotFound::create();

            $post->delete($actor, $this->clock->now());

            $this->posts->remove($post);
            $this->events->publish(...$post->releaseEvents());

            if ($post->content instanceof PictureContent) {
                $this->images->removeAllOf(ImageOwner::post($post->id));
            }
        });
    }
}
