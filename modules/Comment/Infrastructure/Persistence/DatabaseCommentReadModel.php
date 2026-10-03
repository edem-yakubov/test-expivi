<?php

declare(strict_types=1);

namespace Modules\Comment\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;
use Modules\Comment\Application\Data\CommentPage;
use Modules\Comment\Application\Data\CommentView;
use Modules\Comment\Application\Data\CommentViewerFlags;
use Modules\Comment\Application\Query\CommentReadModel;
use Modules\Comment\Domain\Model\CommentId;
use Modules\Identity\Application\Contract\AuthorView;
use Modules\Media\Application\Contract\ImageLibrary;
use Modules\Media\Application\Contract\ImageView;
use Modules\Shared\Application\Data\PageMeta;
use Modules\Shared\Domain\Model\ImageId;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use stdClass;

/**
 * Comment views with one query (authors joined read-only from the Identity module's users table) plus one batch
 * lookup of author avatars.
 */
final readonly class DatabaseCommentReadModel implements CommentReadModel
{
    public function __construct(
        private DatabaseManager $database,
        private ImageLibrary $images,
    ) {}

    public function find(CommentId $commentId, UserId $viewer): ?CommentView
    {
        $row = $this->baseQuery()
            ->where('comments.id', $commentId->value)
            ->first();

        return $row instanceof stdClass ? $this->toViews([$row], $viewer)[0] : null;
    }

    public function forPost(PostId $postId, ?string $cursor, int $limit, UserId $viewer): CommentPage
    {
        return $this->page(
            $this->baseQuery()
                ->where('comments.post_id', $postId->value)
                ->orderBy('comments.id'),
            $cursor,
            $limit,
            $viewer
        );
    }

    public function byAuthor(UserId $author, ?string $cursor, int $limit, UserId $viewer): CommentPage
    {
        return $this->page(
            $this->baseQuery()
                ->where('comments.author_id', $author->value)
                ->orderByDesc('comments.id'),
            $cursor,
            $limit,
            $viewer
        );
    }

    private function page(Builder $query, ?string $cursor, int $limit, UserId $viewer): CommentPage
    {
        $page = $query->cursorPaginate($limit, ['*'], 'cursor', $cursor);
        $rows = array_values(array_filter($page->items(), fn (mixed $row): bool => $row instanceof stdClass));

        return new CommentPage($this->toViews($rows, $viewer), new PageMeta($page->nextCursor()?->encode(), $limit));
    }

    private function baseQuery(): Builder
    {
        return $this->database->connection()
            ->table('comments')
            ->join('users as authors', 'authors.id', '=', 'comments.author_id')
            ->select([
                'comments.id',
                'comments.post_id',
                'comments.text',
                'comments.created_at',
                'comments.author_id',
                'authors.name as author_name',
                'authors.username as author_username',
                'authors.avatar_image_id as author_avatar_image_id',
            ]);
    }

    /**
     * @param  list<stdClass>  $rows
     * @return list<CommentView>
     */
    private function toViews(array $rows, UserId $viewer): array
    {
        $avatarIds = [];

        foreach ($rows as $row) {
            if ($row->author_avatar_image_id !== null) {
                $avatarIds[] = ImageId::fromString($row->author_avatar_image_id);
            }
        }

        $avatars = $this->images->views($avatarIds);

        return array_map(fn (stdClass $row): CommentView => $this->toView($row, $viewer, $avatars), $rows);
    }

    /**
     * @param  array<string, ImageView>  $avatars
     */
    private function toView(stdClass $row, UserId $viewer, array $avatars): CommentView
    {
        return new CommentView(
            id: $row->id,
            postId: $row->post_id,
            text: $row->text,
            author: new AuthorView(
                $row->author_id,
                $row->author_name,
                $row->author_username,
                $row->author_avatar_image_id === null ? null : ($avatars[$row->author_avatar_image_id] ?? null),
            ),
            createdAt: CarbonImmutable::parse($row->created_at),
            viewer: new CommentViewerFlags(canDelete: $row->author_id === $viewer->value),
        );
    }
}
