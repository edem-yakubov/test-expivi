<?php

declare(strict_types=1);

namespace Modules\Post\Application\Data;

use Spatie\LaravelData\Data;

/**
 * What a bulk delete did, per id: deleted, or failed with a reason ("not_found", "forbidden").
 */
final class BulkDeleteResult extends Data
{
    /**
     * Plain arrays, not nested Data objects, so the response isn't wrapped twice.
     *
     * @param  list<string>  $deleted
     * @param  list<array{id: string, reason: 'not_found'|'forbidden'}>  $failed
     */
    public function __construct(
        public array $deleted,
        public array $failed,
    ) {}
}
