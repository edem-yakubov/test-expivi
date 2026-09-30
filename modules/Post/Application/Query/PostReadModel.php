<?php

declare(strict_types=1);

namespace Modules\Post\Application\Query;

use Modules\Post\Application\Data\PostPage;
use Modules\Post\Application\Data\PostView;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

/**
 * Read side for posts: returns ready-to-render views (author included) without hydrating aggregates.
 */
interface PostReadModel
{
    /**
     * @param  UserId  $viewer  the user asking, for viewer-specific flags such as can_delete
     */
    public function find(PostId $postId, UserId $viewer): ?PostView;

    /**
     * All posts, newest first, keyset-paginated on the time-ordered post id. The search matches text containing the
     * query (case-insensitive) or, from 3 characters on, text with a word similar to it (typos).
     */
    public function timeline(?string $search, ?string $cursor, int $limit, UserId $viewer): PostPage;

    /**
     * The author's posts, newest first, keyset-paginated.
     */
    public function byAuthor(UserId $author, ?string $cursor, int $limit, UserId $viewer): PostPage;

    /**
     * Posts the user liked, most recently liked first, keyset-paginated on the like (whose id is time-ordered too).
     */
    public function likedBy(UserId $user, ?string $cursor, int $limit, UserId $viewer): PostPage;

    /**
     * Posts with an id newer than $after, newest first, going back $overlapMilliseconds before $after's creation
     * time so that posts committed slightly out of id order are not missed. At most $limit posts.
     *
     * @return array{posts: list<PostView>, hasMore: bool}
     */
    public function newerThan(?PostId $after, int $overlapMilliseconds, int $limit, UserId $viewer): array;
}
