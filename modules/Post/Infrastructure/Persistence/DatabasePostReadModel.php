<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Modules\Identity\Application\Contract\AuthorView;
use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Contract\ImageView;
use Modules\Post\Application\Contract\PostCounters;
use Modules\Post\Application\Data\PostPage;
use Modules\Post\Application\Data\PostView;
use Modules\Post\Application\Data\VideoView;
use Modules\Post\Application\Data\ViewerFlags;
use Modules\Post\Application\Query\PostReadModel;
use Modules\Shared\Application\Data\PageMeta;
use Modules\Shared\Domain\Model\ImageId;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use stdClass;

/**
 * Builds post views without hydrating aggregates: one SQL query for the posts, their authors (a read-only join on the
 * Identity module's users table) and type rows, plus two batch lookups: picture images through the Media contract,
 * and like and comment counts from the cache (D15.1).
 */
final readonly class DatabasePostReadModel implements PostReadModel
{
    public function __construct(
        private DatabaseManager $database,
        private ImageLibrary $images,
        private PostCounters $counters,
    ) {}

    public function find(PostId $postId, UserId $viewer): ?PostView
    {
        $row = $this->baseQuery($viewer)
            ->where('posts.id', $postId->value)
            ->first();

        return $row instanceof stdClass ? $this->toViews([$row], $viewer)[0] : null;
    }

    public function timeline(?string $search, ?string $cursor, int $limit, UserId $viewer): PostPage
    {
        $query = $this->baseQuery($viewer)
            ->orderByDesc('posts.id');

        if ($search !== null) {
            $this->search($query, $search);
        }

        return $this->page($query, $cursor, $limit, $viewer);
    }

    /**
     * Keyset pagination on the ordering column (a time-ordered id): WHERE id < :cursor, whatever the page depth.
     */
    private function page(Builder $query, ?string $cursor, int $limit, UserId $viewer): PostPage
    {
        $page = $query->cursorPaginate($limit, ['*'], 'cursor', $cursor);

        return new PostPage(
            $this->toViews($this->rowsOf($page->items()), $viewer),
            new PageMeta($page->nextCursor()?->encode(), $limit),
        );
    }

    public function byAuthor(UserId $author, ?string $cursor, int $limit, UserId $viewer): PostPage
    {
        return $this->page(
            $this->baseQuery($viewer)
                ->where('posts.author_id', $author->value)
                ->orderByDesc('posts.id'),
            $cursor,
            $limit,
            $viewer,
        );
    }

    public function likedBy(UserId $user, ?string $cursor, int $limit, UserId $viewer): PostPage
    {
        $query = $this->baseQuery($viewer)
            // Read-only join on the Like module's table: the user's likes, ordered by when they happened
            ->join('likes as profile_likes', function (JoinClause $join) use ($user): void {
                $join->on('profile_likes.post_id', '=', 'posts.id')
                    ->where('profile_likes.user_id', '=', $user->value);
            })
            ->addSelect('profile_likes.id as like_id')
            ->orderByDesc('like_id');

        return $this->page($query, $cursor, $limit, $viewer);
    }

    public function newerThan(?PostId $after, int $overlapMilliseconds, int $limit, UserId $viewer): array
    {
        $query = $this->baseQuery($viewer)
            ->orderByDesc('posts.id')
            ->limit($limit + 1);

        if ($after !== null) {
            $query->where('posts.id', '>', $this->earliestIdBefore($after, $overlapMilliseconds))
                ->where('posts.id', '<>', $after->value);
        }

        $rows = $this->rowsOf($query->get()->all());

        return [
            'posts' => $this->toViews(array_slice($rows, 0, $limit), $viewer),
            'hasMore' => count($rows) > $limit,
        ];
    }

    /**
     * Text containing the query (case-insensitive, LIKE wildcards escaped) or, from 3 characters on, a word similar to
     * it (pg_trgm word similarity, default threshold 0.6). Both conditions are served by the GIN trigram index.
     */
    private function search(Builder $query, string $search): void
    {
        $pattern = '%'.addcslashes($search, '\\%_').'%';

        $query->where(function (Builder $matches) use ($search, $pattern): void {
            $matches->where('posts.text', 'ilike', $pattern);

            if (mb_strlen($search) >= 3) {
                $matches->orWhereRaw('? <% posts.text', [$search]);
            }
        });
    }

    /**
     * The smallest UUID v7 that could have been generated $overlapMilliseconds before $after (its first 48 bits are
     * the creation time in milliseconds). Ids that aren't v7 carry no time, so the bound is the id itself.
     */
    private function earliestIdBefore(PostId $after, int $overlapMilliseconds): string
    {
        $hex = str_replace('-', '', $after->value);

        if ($hex[12] !== '7') {
            return $after->value;
        }

        $milliseconds = max(0, (int) hexdec(substr($hex, 0, 12)) - $overlapMilliseconds);
        $time = str_pad(dechex($milliseconds), 12, '0', STR_PAD_LEFT);

        return sprintf('%s-%s-7000-8000-000000000000', substr($time, 0, 8), substr($time, 8, 4));
    }

    /**
     * @param  array<array-key, mixed>  $items
     * @return list<stdClass>
     */
    private function rowsOf(array $items): array
    {
        return array_values(array_filter($items, fn (mixed $item): bool => $item instanceof stdClass));
    }

    /**
     * @param  list<stdClass>  $rows
     * @return list<PostView>
     */
    private function toViews(array $rows, UserId $viewer): array
    {
        $imageIds = [];

        foreach ($rows as $row) {
            foreach ([$row->picture_image_id, $row->author_avatar_image_id] as $imageId) {
                if ($imageId !== null) {
                    $imageIds[] = ImageId::fromString($imageId);
                }
            }
        }

        $images = $this->images->views($imageIds);
        $counts = $this->counters->countsOf(
            array_map(fn (stdClass $row): PostId => PostId::fromString($row->id), $rows)
        );

        return array_map(
            fn (stdClass $row): PostView => $this->toView($row, $viewer, $images, $counts[$row->id]),
            $rows,
        );
    }

    private function baseQuery(UserId $viewer): Builder
    {
        return $this->database->connection()
            ->table('posts')
            ->join('users as authors', 'authors.id', '=', 'posts.author_id')
            ->leftJoin('post_videos', 'post_videos.post_id', '=', 'posts.id')
            ->leftJoin('post_pictures', 'post_pictures.post_id', '=', 'posts.id')
            // Read-only join on the Like module's table for the viewer's own like
            ->leftJoin('likes as viewer_likes', function (JoinClause $join) use ($viewer): void {
                $join->on('viewer_likes.post_id', '=', 'posts.id')
                    ->where('viewer_likes.user_id', '=', $viewer->value);
            })
            ->select([
                'posts.id',
                'posts.type',
                'posts.text',
                'posts.created_at',
                'posts.author_id',
                'authors.name as author_name',
                'authors.username as author_username',
                'authors.avatar_image_id as author_avatar_image_id',
                'post_videos.url as video_url',
                'post_videos.provider as video_provider',
                'post_pictures.image_id as picture_image_id',
                'viewer_likes.id as viewer_like_id',
            ]);
    }

    /**
     * @param  array<string, ImageView>  $images
     * @param  array{likes: int, comments: int}  $counts
     */
    private function toView(stdClass $row, UserId $viewer, array $images, array $counts): PostView
    {
        return new PostView(
            id: $row->id,
            type: $row->type,
            text: $row->text,
            author: new AuthorView(
                $row->author_id,
                $row->author_name,
                $row->author_username,
                $row->author_avatar_image_id === null ? null : ($images[$row->author_avatar_image_id] ?? null),
            ),
            video: $row->video_url === null ? null : new VideoView($row->video_url, $row->video_provider),
            picture: $row->picture_image_id === null ? null : ($images[$row->picture_image_id] ?? null),
            likesCount: $counts['likes'],
            commentsCount: $counts['comments'],
            createdAt: CarbonImmutable::parse($row->created_at),
            viewer: new ViewerFlags(
                canDelete: $row->author_id === $viewer->value,
                hasLiked: $row->viewer_like_id !== null
            ),
        );
    }
}
