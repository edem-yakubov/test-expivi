<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Model;

/**
 * A linked video (videos are stored as URLs, never uploaded) with an optional caption.
 */
final readonly class VideoContent implements PostContent
{
    public function __construct(
        public VideoUrl $video,
        public ?PostText $caption = null,
    ) {}

    public function type(): PostType
    {
        return PostType::Video;
    }

    public function text(): ?PostText
    {
        return $this->caption;
    }
}
