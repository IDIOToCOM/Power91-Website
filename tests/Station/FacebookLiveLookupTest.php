<?php

namespace App\Tests\Station;

use App\Station\FacebookLiveBroadcast;
use App\Station\FacebookLiveLookup;
use App\Station\FacebookWatchSettings;
use App\Station\StationCatalog;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class FacebookLiveLookupTest extends TestCase
{
    public function testPageLiveWithoutTokenUsesPublicPageNotFallbackVideo(): void
    {
        $seen = [];
        $http = new MockHttpClient(function (string $method, string $url) use (&$seen): MockResponse {
            $seen[] = $url;
            self::assertSame('GET', $method);

            return new MockResponse('<html><head><link rel="canonical" href="https://www.facebook.com/'.StationCatalog::FACEBOOK_PAGE_ID.'"></head></html>');
        });

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), '', StationCatalog::FACEBOOK_PAGE_ID, StationCatalog::FACEBOOK_VIDEO_URL, 'page');

        self::assertNull($lookup->current());
        self::assertSame('https://www.facebook.com/'.StationCatalog::FACEBOOK_PAGE_ID, $seen[0]);
    }

    public function testGraphPageVideosLiveStatusBecomesTheHomepageEmbed(): void
    {
        $permalink = 'https://www.facebook.com/100063770387140/videos/1113533604714347/';
        $http = new MockHttpClient(static function (string $method, string $url) use ($permalink): MockResponse {
            self::assertStringContainsString('/100063770387140/videos', $url);
            self::assertStringContainsString('live_status', $url);

            return new MockResponse(json_encode([
                'data' => [[
                    'id' => '1113533604714347',
                    'title' => 'Tug-anan sa Power 91',
                    'live_status' => 'LIVE',
                    'permalink_url' => $permalink,
                ]],
            ], \JSON_THROW_ON_ERROR), ['http_code' => 200]);
        });

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), 'page-token', StationCatalog::FACEBOOK_PAGE_ID, StationCatalog::FACEBOOK_VIDEO_URL, 'page');
        $live = $lookup->current();

        self::assertNotNull($live);
        self::assertTrue($live->detectedLive);
        self::assertSame($permalink, $live->permalink);
        self::assertSame('Tug-anan sa Power 91', $live->title);
    }

    public function testGraphEmptyPageVideosMeansNotLive(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode(['data' => []], \JSON_THROW_ON_ERROR), ['http_code' => 200]),
        ]);

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), 'page-token', StationCatalog::FACEBOOK_PAGE_ID, StationCatalog::FACEBOOK_VIDEO_URL, 'page');

        self::assertNull($lookup->current());
    }

    public function testConfiguredPageIdIsUsedForGraphLookup(): void
    {
        $permalink = 'https://www.facebook.com/your-test-page/videos/99/';
        $http = new MockHttpClient(static function (string $method, string $url) use ($permalink): MockResponse {
            self::assertStringContainsString('/555111222/videos', $url);

            return new MockResponse(json_encode([
                'data' => [[
                    'id' => '99',
                    'title' => 'Test live',
                    'live_status' => 'LIVE_NOW',
                    'permalink_url' => $permalink,
                ]],
            ], \JSON_THROW_ON_ERROR));
        });

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), 'page-token', '555111222', '', 'page');
        $live = $lookup->current();

        self::assertNotNull($live);
        self::assertTrue($live->detectedLive);
        self::assertSame('555111222', $lookup->pageId());
        self::assertSame($permalink, $live->permalink);
    }

    public function testLiveVideosFallbackWhenPageVideosErrors(): void
    {
        $permalink = 'https://www.facebook.com/page/videos/42/';
        $http = new MockHttpClient(static function (string $method, string $url) use ($permalink): MockResponse {
            if (str_contains($url, '/videos') && !str_contains($url, 'live_videos')) {
                return new MockResponse(json_encode([
                    'error' => ['message' => '(#10) Application does not have permission', 'code' => 10],
                ], \JSON_THROW_ON_ERROR), ['http_code' => 400]);
            }

            self::assertStringContainsString('/100063770387140/live_videos', $url);

            return new MockResponse(json_encode([
                'data' => [[
                    'id' => '42',
                    'title' => 'Fallback live',
                    'permalink_url' => $permalink,
                    'status' => 'LIVE',
                ]],
            ], \JSON_THROW_ON_ERROR));
        });

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), 'page-token', StationCatalog::FACEBOOK_PAGE_ID, '', 'page');
        $live = $lookup->current();

        self::assertNotNull($live);
        self::assertTrue($live->detectedLive);
        self::assertSame($permalink, $live->permalink);
    }

    public function testProfileModeQueriesMeLiveVideos(): void
    {
        $permalink = 'https://www.facebook.com/you/videos/1/';
        $http = new MockHttpClient(static function (string $method, string $url) use ($permalink): MockResponse {
            self::assertStringContainsString('/me/live_videos', $url);

            return new MockResponse(json_encode([
                'data' => [[
                    'id' => '1',
                    'title' => 'My live',
                    'permalink_url' => $permalink,
                    'status' => 'LIVE',
                ]],
            ], \JSON_THROW_ON_ERROR));
        });

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), 'user-token', '', '', 'profile');

        self::assertTrue($lookup->isProfileMode());
        self::assertSame('me', $lookup->pageId());
        $live = $lookup->current();
        self::assertNotNull($live);
        self::assertTrue($live->detectedLive);
        self::assertSame($permalink, $live->permalink);
    }

    public function testProducerVideoIdIsReadWhenLive(): void
    {
        $permalink = 'https://www.facebook.com/watch/?v=1655934622838688';
        $http = new MockHttpClient(static function (string $method, string $url) use ($permalink): MockResponse {
            self::assertStringContainsString('/1655934622838688', $url);
            self::assertStringNotContainsString('live_videos', $url);

            return new MockResponse(json_encode([
                'id' => '1655934622838688',
                'title' => 'Main account live',
                'permalink_url' => $permalink,
                'live_status' => 'LIVE_NOW',
            ], \JSON_THROW_ON_ERROR));
        });

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), 'user-token', '', '', 'profile', '1655934622838688');
        $live = $lookup->current();

        self::assertNotNull($live);
        self::assertTrue($live->detectedLive);
        self::assertSame($permalink, $live->permalink);
        self::assertSame('Main account live', $live->title);
    }

    public function testProfileModeUsesMeVideosLiveStatus(): void
    {
        $permalink = 'https://www.facebook.com/watch/?v=99';
        $http = new MockHttpClient(static function (string $method, string $url) use ($permalink): MockResponse {
            if (str_contains($url, '/me/live_videos')) {
                return new MockResponse(json_encode(['data' => []], \JSON_THROW_ON_ERROR));
            }

            self::assertStringContainsString('/me/videos', $url);

            return new MockResponse(json_encode([
                'data' => [[
                    'id' => '99',
                    'title' => 'Timeline live',
                    'live_status' => 'LIVE',
                    'permalink_url' => $permalink,
                ]],
            ], \JSON_THROW_ON_ERROR));
        });

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), 'user-token', '', '', 'profile');
        $live = $lookup->current();

        self::assertNotNull($live);
        self::assertTrue($live->detectedLive);
        self::assertSame($permalink, $live->permalink);
    }

    public function testPublicLiveRedirectBecomesEmbed(): void
    {
        $http = new MockHttpClient(static function (string $method, string $url): MockResponse {
            if (str_ends_with($url, '/live/')) {
                return new MockResponse(
                    '<html><head><meta property="og:url" content="https://www.facebook.com/watch/?v=999000111"></head><body>LIVE NOW</body></html>',
                    ['http_code' => 200, 'response_headers' => ['location' => 'https://www.facebook.com/watch/?v=999000111']],
                );
            }

            return new MockResponse('<html><head><link rel="canonical" href="https://www.facebook.com/page"></head></html>');
        });

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), '', StationCatalog::FACEBOOK_PAGE_ID, StationCatalog::FACEBOOK_VIDEO_URL, 'page');
        $live = $lookup->current();

        self::assertInstanceOf(FacebookLiveBroadcast::class, $live);
        self::assertTrue($live->detectedLive);
        self::assertSame('https://www.facebook.com/watch/?v=999000111', $live->permalink);
    }

    public function testOfflineFallbackVideoIsNotTreatedAsLive(): void
    {
        $fallback = StationCatalog::FACEBOOK_VIDEO_URL;
        $http = new MockHttpClient(static fn (): MockResponse => new MockResponse(
            '<html><head><meta property="og:url" content="'.$fallback.'"></head><body>LIVE NOW</body></html>',
        ));

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), '', StationCatalog::FACEBOOK_PAGE_ID, $fallback, 'page');

        self::assertNull($lookup->current());
    }

    public function testGraphLiveStatusHelper(): void
    {
        self::assertTrue(FacebookLiveLookup::isGraphLiveStatus('LIVE'));
        self::assertTrue(FacebookLiveLookup::isGraphLiveStatus('live_now'));
        self::assertFalse(FacebookLiveLookup::isGraphLiveStatus('VOD'));
        self::assertFalse(FacebookLiveLookup::isGraphLiveStatus(''));
    }

    public function testVideoIdParsingHelpers(): void
    {
        self::assertSame('111', FacebookLiveLookup::videoIdFromUrl('https://www.facebook.com/page/videos/111/'));
        self::assertSame('222', FacebookLiveLookup::videoIdFromUrl('https://www.facebook.com/video.php?v=222'));
        self::assertSame('333', FacebookLiveLookup::videoIdFromUrl('https://www.facebook.com/watch?v=333'));
        self::assertSame('444', FacebookLiveLookup::videoIdFromUrl('https://www.facebook.com/watch/?v=444'));
        self::assertNull(FacebookLiveLookup::videoIdFromUrl('https://example.com/not-a-video'));
        self::assertSame(
            'https://www.facebook.com/110526740313462/videos/1693166712467140/',
            FacebookLiveBroadcast::permalinkFrom('https://www.facebook.com/110526740313462/videos/1693166712467140/'),
        );
        self::assertNull(FacebookLiveBroadcast::permalinkFrom('https://evil.example/?v=1693166712467140'));
    }

    public function testHomepagePluginEmbedUrlUsesPageLivePlugin(): void
    {
        $lookup = new FacebookLiveLookup(
            new MockHttpClient(),
            new ArrayAdapter(),
            new NullLogger(),
            $this->watchSettingsStub(),
            '',
            '110526740313462',
            '',
            'page',
        );

        $embed = $lookup->homepagePluginEmbedUrl();

        self::assertNotNull($embed);
        self::assertStringContainsString('facebook.com/plugins/video.php', $embed);
        self::assertStringContainsString(rawurlencode('https://www.facebook.com/110526740313462/live/'), $embed);
    }

    public function testDemoModeShowsPublicVideoWithoutGraph(): void
    {
        $http = new MockHttpClient(static function (): MockResponse {
            self::fail('Graph should not be called in demo mode.');
        });

        $lookup = new FacebookLiveLookup($http, new ArrayAdapter(), new NullLogger(), $this->watchSettingsStub(), '', '', StationCatalog::FACEBOOK_VIDEO_URL, 'page', '', '1');
        $live = $lookup->current();

        self::assertTrue($lookup->isDemoLive());
        self::assertNotNull($live);
        self::assertTrue($live->detectedLive);
        self::assertSame(StationCatalog::FACEBOOK_VIDEO_URL, $live->permalink);
    }

    private function watchSettingsStub(): FacebookWatchSettings
    {
        $stub = $this->createMock(FacebookWatchSettings::class);
        $stub->method('embedBroadcast')->willReturn(null);

        return $stub;
    }
}