<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence;

use Illuminate\Database\DatabaseManager;
use Modules\Post\Application\Contract\PostDirectory;
use Modules\Shared\Domain\Model\PostId;
use Modules\Shared\Domain\Model\UserId;

final readonly class DatabasePostDirectory implements PostDirectory
{
    public function __construct(private DatabaseManager $database) {}

    public function authorOf(PostId $postId): ?UserId
    {
        $authorId = $this->database->connection()
            ->table('posts')
            ->where('id', $postId->value)
            ->value('author_id');

        return is_string($authorId) ? UserId::fromString($authorId) : null;
    }
}
