<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Model;

enum PostType: string
{
    case Text = 'text';
    case Picture = 'picture';
    case Video = 'video';
}
