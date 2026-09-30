<?php

declare(strict_types=1);

namespace Modules\Post\Application\Command;

use Modules\Post\Domain\Model\PostText;
use Modules\Post\Domain\Model\PostType;
use Modules\Post\Domain\Model\VideoUrl;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\ProhibitedUnless;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Attributes\Validation\Url;
use Spatie\LaravelData\Data;

/**
 * Input for POST /posts. The type decides which fields are needed: text posts need text; video posts need a
 * video_url and may have text as a caption. Picture posts arrive with the media work (Step 5).
 *
 * text and video_url deliberately have no default values: laravel-data skips every rule of an absent property that
 * has a default, which would silently disable the RequiredIf rules.
 */
final class CreatePost extends Data
{
    public function __construct(
        #[In(PostType::Text, PostType::Video)]
        public string $type,
        #[RequiredIf('type', PostType::Text), Max(PostText::MAX_LENGTH)]
        public ?string $text,
        #[RequiredIf('type', PostType::Video), ProhibitedUnless('type', PostType::Video), Url('https'), Max(VideoUrl::MAX_LENGTH)]
        public ?string $videoUrl,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'type.in' => 'The type must be text or video.',
            'text.required_if' => 'A text post needs text.',
            'video_url.required_if' => 'A video post needs a video URL.',
            'video_url.prohibited_unless' => 'Only video posts can have a video URL.',
            'video_url.url' => 'The video URL must be a valid https URL.',
        ];
    }
}
