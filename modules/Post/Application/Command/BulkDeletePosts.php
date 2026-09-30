<?php

declare(strict_types=1);

namespace Modules\Post\Application\Command;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Data;

/**
 * Input for POST /posts/bulk-delete: 1 to 100 distinct post ids.
 */
final class BulkDeletePosts extends Data
{
    public const MAX_IDS = 100;

    /**
     * @param  list<string>  $ids
     */
    public function __construct(
        #[Min(1), Max(self::MAX_IDS)]
        public array $ids,
    ) {}

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['ids.*' => ['required', 'string', 'uuid', 'distinct']];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'ids.max' => 'At most 100 posts can be deleted at once.',
            'ids.*.uuid' => 'Every id must be a post id (UUID).',
            'ids.*.distinct' => 'Every id may appear only once.',
        ];
    }
}
