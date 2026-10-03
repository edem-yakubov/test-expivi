<?php

declare(strict_types=1);

namespace Modules\Like\Infrastructure\Persistence;

use Illuminate\Database\DatabaseManager;
use Modules\Post\Application\Contract\LikeCounts;
use Modules\Shared\Domain\Model\PostId;

final readonly class DatabaseLikeCounts implements LikeCounts
{
    public function __construct(private DatabaseManager $database) {}

    public function forPosts(array $postIds): array
    {
        if ($postIds === []) {
            return [];
        }

        $totals = $this->database->connection()
            ->table('likes')
            ->select('post_id')
            ->selectRaw('count(*) as total')
            ->whereIn('post_id', array_map(fn (PostId $postId): string => $postId->value, $postIds))
            ->groupBy('post_id')
            ->pluck('total', 'post_id');

        $counts = [];

        foreach ($totals as $postId => $total) {
            $counts[(string) $postId] = (int) $total;
        }

        return $counts;
    }
}
