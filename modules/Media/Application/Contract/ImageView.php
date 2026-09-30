<?php

declare(strict_types=1);

namespace Modules\Media\Application\Contract;

use Spatie\LaravelData\Data;

/**
 * An image as clients render it. Dimensions let them reserve space before it loads; thumbnails are null until
 * processing is ready, and the original stays available even when processing failed.
 */
final class ImageView extends Data
{
    public function __construct(
        public string $id,
        public string $status,
        public int $width,
        public int $height,
        public string $originalUrl,
        public ?ThumbnailUrls $thumbnails,
    ) {}
}
