<?php

declare(strict_types=1);

namespace Modules\Media\Infrastructure\Persistence;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Spatie's media record with a UUID v7 primary key.
 */
final class MediaModel extends Media
{
    use HasUuids;
}
