<?php

declare(strict_types=1);

namespace Modules\Comment\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * Persistence model of the comments table. Unguarded because it is only ever filled by CommentMapper, never from
 * request input.
 *
 * @property string $id
 * @property string $post_id
 * @property string $author_id
 * @property string $text
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table(name: 'comments', keyType: 'string', incrementing: false)]
#[Unguarded]
final class CommentModel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
