<?php

declare(strict_types=1);

namespace Modules\Like\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * Persistence model of the likes table. Unguarded because it is only ever filled by the repository, never from
 * request input.
 *
 * @property string $id
 * @property string $post_id
 * @property string $user_id
 * @property CarbonImmutable $created_at
 */
#[Table(name: 'likes', keyType: 'string', incrementing: false, timestamps: false)]
#[Unguarded]
final class LikeModel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime'];
    }
}
