<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Exception;

use Modules\Post\Domain\Model\VideoUrl;
use Modules\Shared\Domain\Exception\InvariantViolation;

final class InvalidVideoUrl extends InvariantViolation
{
    public static function missing(): self
    {
        return self::forField('video_url', 'A video post needs a video URL.');
    }

    public static function notHttps(): self
    {
        return self::forField('video_url', 'The video URL must be a valid https URL.');
    }

    public static function tooLong(): self
    {
        return self::forField(
            'video_url',
            sprintf('The video URL may not be longer than %d characters.', VideoUrl::MAX_LENGTH)
        );
    }

    public static function siteNotAllowed(): self
    {
        return self::forField('video_url', 'Videos from this site are not supported.');
    }
}
