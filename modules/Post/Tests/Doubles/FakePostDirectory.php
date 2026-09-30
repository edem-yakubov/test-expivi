<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Doubles;

use Modules\Post\Application\Contract\PostDirectory;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final class FakePostDirectory implements PostDirectory
{
    /** @var array<string, UserId> */
    private array $authors = [];

    public function add(PostId $postId, UserId $author): void
    {
        $this->authors[$postId->value] = $author;
    }

    public function authorOf(PostId $postId): ?UserId
    {
        return $this->authors[$postId->value] ?? null;
    }
}
