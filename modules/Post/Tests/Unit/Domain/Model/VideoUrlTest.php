<?php

declare(strict_types=1);

namespace Modules\Post\Tests\Unit\Domain\Model;

use Modules\Post\Domain\Exception\InvalidVideoUrl;
use Modules\Post\Domain\Model\AllowedVideoHosts;
use Modules\Post\Domain\Model\VideoProvider;
use Modules\Post\Domain\Model\VideoUrl;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VideoUrlTest extends TestCase
{
    private AllowedVideoHosts $defaults;

    protected function setUp(): void
    {
        $this->defaults = new AllowedVideoHosts(['youtube.com', 'youtu.be', 'vimeo.com']);
    }

    /**
     * @return array<string, array{string, VideoProvider}>
     */
    public static function allowedUrls(): array
    {
        return [
            'youtube' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ', VideoProvider::YouTube],
            'youtube mobile' => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ', VideoProvider::YouTube],
            'youtube short link' => ['https://youtu.be/dQw4w9WgXcQ', VideoProvider::YouTube],
            'vimeo' => ['https://vimeo.com/76979871', VideoProvider::Vimeo],
            'vimeo player' => ['https://player.vimeo.com/video/76979871', VideoProvider::Vimeo],
            'upper-case scheme and host' => ['HTTPS://WWW.YOUTUBE.COM/watch?v=x', VideoProvider::YouTube],
        ];
    }

    #[DataProvider('allowedUrls')]
    public function test_accepts_https_urls_on_allowed_sites_and_detects_the_provider(
        string $url,
        VideoProvider $provider
    ): void {
        $video = VideoUrl::fromString($url, $this->defaults);

        $this->assertSame($url, $video->value);
        $this->assertSame($provider, $video->provider);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function rejectedUrls(): array
    {
        return [
            'plain http' => ['http://www.youtube.com/watch?v=x', 'The video URL must be a valid https URL.'],
            'not a url' => ['youtube.com/watch?v=x', 'The video URL must be a valid https URL.'],
            'javascript' => ['javascript:alert(1)', 'The video URL must be a valid https URL.'],
            'other site' => ['https://example.com/video.mp4', 'Videos from this site are not supported.'],
            'lookalike domain' => ['https://evilyoutube.com/watch?v=x', 'Videos from this site are not supported.'],
            'allowed name as subdomain' => [
                'https://youtube.com.evil.test/watch?v=x',
                'Videos from this site are not supported.',
            ],
            'too long' => [
                'https://youtu.be/'.str_repeat('a', 2032),
                'The video URL may not be longer than 2048 characters.',
            ],
        ];
    }

    #[DataProvider('rejectedUrls')]
    public function test_rejects_urls_that_are_not_https_or_not_on_an_allowed_site(string $url, string $message): void
    {
        try {
            VideoUrl::fromString($url, $this->defaults);
            $this->fail('Expected InvalidVideoUrl.');
        } catch (InvalidVideoUrl $exception) {
            $this->assertSame($message, $exception->getMessage());
            $this->assertSame('video_url', $exception->field());
        }
    }

    public function test_an_empty_allowlist_accepts_any_https_site_without_a_provider(): void
    {
        $video = VideoUrl::fromString('https://example.com/video.mp4', new AllowedVideoHosts([]));

        $this->assertNull($video->provider);
    }

    public function test_stored_urls_are_rebuilt_without_checking_the_current_allowlist(): void
    {
        $video = VideoUrl::reconstitute('https://no-longer-allowed.test/v', null);

        $this->assertSame('https://no-longer-allowed.test/v', $video->value);
    }
}
