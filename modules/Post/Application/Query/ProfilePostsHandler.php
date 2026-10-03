<?php

declare(strict_types=1);

namespace Modules\Post\Application\Query;

use Modules\Identity\Application\Contract\UserDirectory;
use Modules\Post\Application\Port\PostReadModel;
use Modules\Post\Application\View\PostPage;
use Modules\Shared\Application\Query\PageRequest;
use Modules\Shared\Domain\Exception\UserNotFound;
use Modules\Shared\Domain\Model\UserId;

/**
 * The post lists of a public profile: what the user wrote and what they liked.
 */
final readonly class ProfilePostsHandler
{
    public function __construct(
        private PostReadModel $posts,
        private UserDirectory $users,
    ) {}

    /**
     * @throws UserNotFound
     */
    public function writtenBy(UserId $user, PageRequest $page, UserId $viewer): PostPage
    {
        $this->assertExists($user);

        return $this->posts->byAuthor($user, $page->cursor, $page->limit, $viewer);
    }

    /**
     * @throws UserNotFound
     */
    public function likedBy(UserId $user, PageRequest $page, UserId $viewer): PostPage
    {
        $this->assertExists($user);

        return $this->posts->likedBy($user, $page->cursor, $page->limit, $viewer);
    }

    private function assertExists(UserId $user): void
    {
        if ($this->users->find($user) === null) {
            throw UserNotFound::create();
        }
    }
}
