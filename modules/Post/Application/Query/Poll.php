<?php

declare(strict_types=1);

namespace Modules\Post\Application\Query;

use Spatie\LaravelData\Attributes\Validation\Uuid;
use Spatie\LaravelData\Data;

/**
 * Input for GET /posts/poll: the newest post id the client has (meta.next_after of its previous poll).
 */
final class Poll extends Data
{
    public function __construct(
        #[Uuid]
        public ?string $after = null,
    ) {}
}
