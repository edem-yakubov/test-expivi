<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Query\Builder;
use Modules\Post\Application\Data\AuthorView;
use Modules\Post\Application\Data\PostView;
use Modules\Post\Application\Data\VideoView;
use Modules\Post\Application\Data\ViewerFlags;
use Modules\Post\Application\Query\PostReadModel;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;
use stdClass;

/**
 * Builds post views with one SQL query: the post, its author (a read-only join on the Identity module's users table)
 * and its type row. No aggregates are hydrated for reading.
 */
final readonly class DatabasePostReadModel implements PostReadModel
{
    public function __construct(private DatabaseManager $database) {}

    public function find(PostId $postId, UserId $viewer): ?PostView
    {
        $row = $this->baseQuery()->where('posts.id', $postId->value)->first();

        return $row instanceof stdClass ? $this->toView($row, $viewer) : null;
    }

    private function baseQuery(): Builder
    {
        return $this->database->connection()->table('posts')
            ->join('users as authors', 'authors.id', '=', 'posts.author_id')
            ->leftJoin('post_videos', 'post_videos.post_id', '=', 'posts.id')
            ->select([
                'posts.id',
                'posts.type',
                'posts.text',
                'posts.created_at',
                'posts.author_id',
                'authors.name as author_name',
                'authors.username as author_username',
                'post_videos.url as video_url',
                'post_videos.provider as video_provider',
            ]);
    }

    private function toView(stdClass $row, UserId $viewer): PostView
    {
        return new PostView(
            id: $row->id,
            type: $row->type,
            text: $row->text,
            author: new AuthorView($row->author_id, $row->author_name, $row->author_username),
            video: $row->video_url === null ? null : new VideoView($row->video_url, $row->video_provider),
            createdAt: CarbonImmutable::parse($row->created_at),
            viewer: new ViewerFlags(canDelete: $row->author_id === $viewer->value),
        );
    }
}
