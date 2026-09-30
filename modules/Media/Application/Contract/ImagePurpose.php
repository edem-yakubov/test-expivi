<?php

declare(strict_types=1);

namespace Modules\Media\Application\Contract;

/**
 * What an image is for. The purpose decides the thumbnails: pictures are scaled down, avatars are cropped square.
 */
enum ImagePurpose: string
{
    case PostPicture = 'post_picture';
    case Avatar = 'avatar';
}
