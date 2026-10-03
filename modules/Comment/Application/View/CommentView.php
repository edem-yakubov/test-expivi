<?php

declare(strict_types=1);

namespace Modules\Comment\Application\View;

use DateTimeImmutable;
use Modules\Identity\Application\Contract\AuthorView;
use Spatie\LaravelData\Data;

/**
 * A comment as clients render it; the author has the same shape as a post's author.
 */
final class CommentView extends Data
{
    public function __construct(
        public string $id,
        public string $postId,
        public string $text,
        public AuthorView $author,
        public DateTimeImmutable $createdAt,
        public CommentViewerFlags $viewer,
    ) {}
}
