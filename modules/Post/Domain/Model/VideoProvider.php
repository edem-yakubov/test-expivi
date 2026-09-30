<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Model;

/**
 * Known video sites, so clients can pick an embed player. Other allowed sites have no provider.
 */
enum VideoProvider: string
{
    case YouTube = 'youtube';
    case Vimeo = 'vimeo';

    public static function detect(string $host): ?self
    {
        return match (true) {
            self::belongsTo($host, 'youtube.com'), self::belongsTo($host, 'youtu.be') => self::YouTube,
            self::belongsTo($host, 'vimeo.com') => self::Vimeo,
            default => null,
        };
    }

    private static function belongsTo(string $host, string $domain): bool
    {
        return $host === $domain || str_ends_with($host, '.'.$domain);
    }
}
