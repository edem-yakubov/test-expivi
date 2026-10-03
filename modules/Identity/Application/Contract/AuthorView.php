<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Contract;

use Modules\Media\Application\Contract\ImageView;
use Spatie\LaravelData\Data;

/**
 * Who wrote a post or a comment, as shown next to it. Other modules' views embed it.
 */
final class AuthorView extends Data
{
    public function __construct(
        public string $id,
        public string $name,
        public string $username,
        public ?ImageView $avatar,
    ) {}
}
