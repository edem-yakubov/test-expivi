<?php

declare(strict_types=1);

namespace Modules\Identity\Application\Command;

use Modules\Media\Application\Contract\ImageUpload;
use Spatie\LaravelData\Attributes\Validation\Dimensions;
use Spatie\LaravelData\Attributes\Validation\File;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Mimes;
use Spatie\LaravelData\Data;

/**
 * Input for POST /me/avatar (multipart). Same limits as picture posts: JPEG, PNG or WebP by content, at most 5 MB and
 * 8192×8192 pixels.
 */
final class ChangeAvatar extends Data
{
    public function __construct(
        #[File, Mimes('jpg', 'png', 'webp'), Max(5 * 1024), Dimensions(maxWidth: 8192, maxHeight: 8192)]
        public ImageUpload $image,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'image.mimes' => 'The image must be a JPEG, PNG or WebP file.',
            'image.max' => 'The image may not be larger than 5 MB.',
            'image.dimensions' => 'The image may not be larger than 8192×8192 pixels.',
        ];
    }
}
