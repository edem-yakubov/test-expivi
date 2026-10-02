<?php

declare(strict_types=1);

namespace Modules\Post\Domain\Model;

use Modules\Post\Domain\Exception\InvalidVideoUrl;
use Stringable;

/**
 * Link to a video on an allowed site: https only (clients embed it in https pages), at most 2048 characters.
 */
final readonly class VideoUrl implements Stringable
{
    public const MAX_LENGTH = 2048;

    private function __construct(
        public string $value,
        public ?VideoProvider $provider,
    ) {}

    public static function fromString(string $value, AllowedVideoHosts $allowedHosts): self
    {
        if (strlen($value) > self::MAX_LENGTH) {
            throw InvalidVideoUrl::tooLong();
        }

        $scheme = parse_url($value, PHP_URL_SCHEME);
        $host = parse_url($value, PHP_URL_HOST);

        if (filter_var($value, FILTER_VALIDATE_URL) === false
            || ! is_string($scheme)
            || strtolower($scheme) !== 'https'
            || ! is_string($host)) {
            throw InvalidVideoUrl::notHttps();
        }

        $host = strtolower($host);

        if (! $allowedHosts->allows($host)) {
            throw InvalidVideoUrl::siteNotAllowed();
        }

        return new self($value, VideoProvider::detect($host));
    }

    /**
     * Rebuilds a stored URL without checking the allowlist again: it may have changed since the post was published.
     */
    public static function reconstitute(string $value, ?VideoProvider $provider): self
    {
        return new self($value, $provider);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
