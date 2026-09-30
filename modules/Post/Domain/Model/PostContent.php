<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Model;

/**
 * What a post consists of. Each post type has its own implementation holding only that type's fields, mirroring
 * the class-table-inheritance schema (posts + post_videos + post_pictures).
 */
interface PostContent
{
    public function type(): PostType;

    public function text(): ?PostText;
}
