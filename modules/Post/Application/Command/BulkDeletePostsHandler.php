<?php

declare(strict_types=1);

namespace Modules\Post\Application\Command;

use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Post\Application\View\BulkDeleteResult;
use Modules\Post\Domain\Model\PictureContent;
use Modules\Post\Domain\Model\Post;
use Modules\Post\Domain\Repository\PostRepository;
use Modules\Shared\Application\Port\Clock;
use Modules\Shared\Application\Port\EventBus;
use Modules\Shared\Application\Port\TransactionManager;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

/**
 * Deletes several of the actor's posts in one request.
 *
 * Partial failures: ids that don't exist or belong to someone else are reported per id and skipped; they don't block
 * the actor's own posts. The database part is all-or-nothing: every deletable post goes in one transaction (rows
 * locked, one DELETE, cascades), so a failure deletes nothing.
 *
 * Storage: files can't take part in the transaction, so picture files are removed by queued, retried jobs dispatched
 * only after the commit, files before rows. The database never points to a missing file; if a job gives up, the
 * orphan sweeper (images:prune-orphans) removes what is left.
 */
final readonly class BulkDeletePostsHandler
{
    public function __construct(
        private PostRepository $posts,
        private TransactionManager $transactions,
        private EventBus $events,
        private Clock $clock,
        private ImageLibrary $images,
    ) {}

    public function handle(BulkDeletePosts $command, UserId $actor): BulkDeleteResult
    {
        $ids = array_map(fn (string $id): PostId => PostId::fromString($id), $command->ids);

        return $this->transactions->run(function () use ($ids, $actor): BulkDeleteResult {
            $found = [];

            foreach ($this->posts->lockForDeletion($ids) as $post) {
                $found[$post->id->value] = $post;
            }

            $now = $this->clock->now();
            $deletable = [];
            $failed = [];

            foreach ($ids as $id) {
                $post = $found[$id->value] ?? null;

                if ($post === null) {
                    $failed[] = ['id' => $id->value, 'reason' => 'not_found'];
                } elseif (! $post->isAuthoredBy($actor)) {
                    $failed[] = ['id' => $id->value, 'reason' => 'forbidden'];
                } else {
                    $post->delete($actor, $now);
                    $deletable[] = $post;
                }
            }

            $this->posts->removeMany($deletable);

            foreach ($deletable as $post) {
                $this->events->publish(...$post->releaseEvents());

                if ($post->content instanceof PictureContent) {
                    $this->images->remove($post->content->image);
                }
            }

            return new BulkDeleteResult(array_map(fn (Post $post): string => $post->id->value, $deletable), $failed);
        });
    }
}
