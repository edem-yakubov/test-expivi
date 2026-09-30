<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Post\Infrastructure\Persistence\Factories\PostModelFactory;

/**
 * Persistence model of the posts base table. Unguarded because it is only ever filled by PostMapper, never from
 * request input.
 *
 * @property string $id
 * @property string $author_id
 * @property string $type
 * @property string|null $text
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
#[Table(name: 'posts', keyType: 'string', incrementing: false)]
#[Unguarded]
#[UseFactory(PostModelFactory::class)]
final class PostModel extends Model
{
    /** @use HasFactory<PostModelFactory> */
    use HasFactory;

    /**
     * @return HasOne<PostVideoModel, $this>
     */
    public function video(): HasOne
    {
        return $this->hasOne(PostVideoModel::class, 'post_id');
    }

    /**
     * @return HasOne<PostPictureModel, $this>
     */
    public function picture(): HasOne
    {
        return $this->hasOne(PostPictureModel::class, 'post_id');
    }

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
