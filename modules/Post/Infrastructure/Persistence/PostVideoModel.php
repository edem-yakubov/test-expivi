<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $post_id
 * @property string $url
 * @property string|null $provider
 */
#[Table(name: 'post_videos', key: 'post_id', keyType: 'string', incrementing: false, timestamps: false)]
#[Unguarded]
final class PostVideoModel extends Model {}
