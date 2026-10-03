<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Doubles;

use Modules\Post\Application\Contract\PostCounters;
use Modules\Shared\Domain\Model\PostId;

final class FakePostCounters implements PostCounters
{
    /** @var array<string, int> */
    public array $likes = [];

    /** @var array<string, int> */
    public array $comments = [];

    public function likes(PostId $postId): int
    {
        return $this->likes[$postId->value] ?? 0;
    }

    public function countsOf(array $postIds): array
    {
        $counts = [];

        foreach ($postIds as $postId) {
            $counts[$postId->value] = [
                'likes' => $this->likes[$postId->value] ?? 0,
                'comments' => $this->comments[$postId->value] ?? 0,
            ];
        }

        return $counts;
    }
}
