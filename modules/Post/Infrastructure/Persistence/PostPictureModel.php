<?php

declare(strict_types=1);

namespace Modules\Post\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $post_id
 * @property string $image_id
 */
#[Table(name: 'post_pictures', key: 'post_id', keyType: 'string', incrementing: false, timestamps: false)]
#[Unguarded]
final class PostPictureModel extends Model {}
