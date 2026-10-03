<?php

declare(strict_types=1);

namespace Modules\Post\Application\Command;

use Modules\Media\Application\Contract\ImageUpload;
use Modules\Post\Domain\Model\PostText;
use Modules\Post\Domain\Model\PostType;
use Modules\Post\Domain\Model\VideoUrl;
use Spatie\LaravelData\Attributes\Validation\Dimensions;
use Spatie\LaravelData\Attributes\Validation\File;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Mimes;
use Spatie\LaravelData\Attributes\Validation\ProhibitedUnless;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Attributes\Validation\Url;
use Spatie\LaravelData\Data;

/**
 * Input for POST /posts. The type decides which fields are needed: text posts need text; video posts need a
 * video_url, picture posts an uploaded image (multipart), and both may have text as a caption.
 *
 * Accepted images: JPEG, PNG or WebP (detected from the content, not the file name), at most 5 MB and 8192×8192
 * pixels. SVG is refused (it can carry scripts), GIF too (animation), and the pixel cap stops decompression bombs
 * before any processing.
 *
 * text, video_url and image deliberately have no default values: laravel-data skips every rule of an absent
 * property that has a default, which would silently disable the RequiredIf rules.
 */
final class CreatePost extends Data
{
    public const MAX_IMAGE_KILOBYTES = 5 * 1024;

    public const MAX_IMAGE_PIXELS = 8192;

    public function __construct(
        #[In(PostType::Text, PostType::Picture, PostType::Video)]
        public string $type,
        #[RequiredIf('type', PostType::Text), Max(PostText::MAX_LENGTH)]
        public ?string $text,
        #[RequiredIf('type', PostType::Video), ProhibitedUnless('type', PostType::Video)]
        #[Url('https'), Max(VideoUrl::MAX_LENGTH)]
        public ?string $videoUrl,
        #[RequiredIf('type', PostType::Picture), ProhibitedUnless('type', PostType::Picture)]
        #[File, Mimes('jpg', 'png', 'webp'), Max(self::MAX_IMAGE_KILOBYTES)]
        #[Dimensions(maxWidth: self::MAX_IMAGE_PIXELS, maxHeight: self::MAX_IMAGE_PIXELS)]
        public ?ImageUpload $image,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'type.in' => 'The type must be text, picture or video.',
            'text.required_if' => 'A text post needs text.',
            'video_url.required_if' => 'A video post needs a video URL.',
            'video_url.prohibited_unless' => 'Only video posts can have a video URL.',
            'video_url.url' => 'The video URL must be a valid https URL.',
            'image.required_if' => 'A picture post needs an image.',
            'image.prohibited_unless' => 'Only picture posts can have an image.',
            'image.mimes' => 'The image must be a JPEG, PNG or WebP file.',
            'image.max' => 'The image may not be larger than 5 MB.',
            'image.dimensions' => 'The image may not be larger than 8192×8192 pixels.',
        ];
    }
}
