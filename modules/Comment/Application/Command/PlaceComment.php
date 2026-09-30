<?php

declare(strict_types=1);

namespace Modules\Comment\Application\Command;

use Modules\Comment\Domain\Model\CommentText;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * Input for POST /posts/{post}/comments.
 */
final class PlaceComment extends Data
{
    public function __construct(
        #[Max(CommentText::MAX_LENGTH)]
        public string $text,
    ) {}
}
