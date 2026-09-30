<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Model;

use Modules\Shared\Domain\Model\ImageId;

/**
 * An uploaded picture (owned by the Media module, referenced by id) with an optional caption.
 */
final readonly class PictureContent implements PostContent
{
    public function __construct(
        public ImageId $image,
        public ?PostText $caption = null,
    ) {}

    public function type(): PostType
    {
        return PostType::Picture;
    }

    public function text(): ?PostText
    {
        return $this->caption;
    }
}
