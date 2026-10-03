<?php

declare(strict_types=1);

namespace Modules\Post\Application\Data;

use DateTimeImmutable;
use Modules\Identity\Application\Contract\AuthorView;
use Modules\Media\Application\Contract\ImageView;
use Spatie\LaravelData\Data;

/**
 * A post as clients render it: everything needed for one card, author included.
 */
final class PostView extends Data
{
    public function __construct(
        public string $id,
        public string $type,
        public ?string $text,
        public AuthorView $author,
        public ?VideoView $video,
        public ?ImageView $picture,
        public int $likesCount,
        public int $commentsCount,
        public DateTimeImmutable $createdAt,
        public ViewerFlags $viewer,
    ) {}
}
