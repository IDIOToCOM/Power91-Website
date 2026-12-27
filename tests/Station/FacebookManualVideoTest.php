<?php

namespace App\Tests\Station;

use App\Station\FacebookLiveBroadcast;
use App\Station\FacebookLiveLookup;
use App\Station\FacebookManualVideo;
use App\Station\FacebookWatchSettings;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class FacebookManualVideoTest extends TestCase
{
    public function testPublicVideoPageSuppliesTheManualPlayerFile(): void
    {
        $permalink = 'https://www.facebook.com/100063770387140/videos/1522617019752546/';
        $file = 'https://video.xx.fbcdn.net/v/t42.1790-2/manual.mp4';

        $http = new MockHttpClient(function (string $method, string $url) use ($permalink, $file): MockResponse {
            self::assertSame('GET', $method);
            if ($permalink === $url) {
                return new MockResponse('{"browser_native_hd_url":"'.str_replace('/', '\\/', $file).'"}');
            }

            self::assertSame($file, $url);

            return new MockResponse('....ftypisom', [
                'response_headers' => ['content-type' => 'video/mp4'],
            ]);
        });

        $video = new FacebookManualVideo($http, $this->lookup($permalink), new ArrayAdapter(), '');

        self::assertSame($file, $video->sourceUrl());
        self::assertNull($video->dashVideoId());
    }

    public function testGraphSourceIsUsedWhenThePageTokenCanReadTheFile(): void
    {
        $permalink = 'https://www.facebook.com/100063770387140/videos/1522617019752546/';
        $file = 'https://video.xx.fbcdn.net/v/t42.1790-2/graph.mp4';

        $http = new MockHttpClient(function (string $method, string $url) use ($file): MockResponse {
            self::assertSame('GET', $method);
            if (str_contains($url, 'graph.facebook.com/v21.0/1522617019752546')) {
                return new MockResponse(json_encode(['source' => $file], \JSON_THROW_ON_ERROR));
            }

            self::assertSame($file, $url);

            return new MockResponse('....ftypisom', [
                'response_headers' => ['content-type' => 'video/mp4'],
            ]);
        });

        $video = new FacebookManualVideo($http, $this->lookup($permalink), new ArrayAdapter(), 'page-token');

        self::assertSame($file, $video->sourceUrl());
        self::assertNull($video->dashVideoId());
    }

    public function testLiveDashSourceUsesTheDashPlayer(): void
    {
        $permalink = 'https://www.facebook.com/DIONA.ATE/videos/1680972743806177/';
        $manifest = 'https://video.xx.fbcdn.net/live/dash/manifest.mpd';

        $http = new MockHttpClient(function (string $method, string $url) use ($manifest): MockResponse {
            self::assertSame('GET', $method);
            if (str_contains($url, 'graph.facebook.com/v21.0/1680972743806177')) {
                return new MockResponse(json_encode(['source' => $manifest], \JSON_THROW_ON_ERROR));
            }
            if ($manifest === $url) {
                return new MockResponse('<?xml version="1.0"?><MPD type="dynamic"></MPD>', [
                    'response_headers' => ['content-type' => 'application/dash+xml'],
                ]);
            }

            return new MockResponse('{"dash_manifest_url":"'.str_replace('/', '\\/', $manifest).'"}');
        });

        $video = new FacebookManualVideo($http, $this->lookup($permalink), new ArrayAdapter(), 'page-token');

        self::assertNull($video->sourceUrl());
        self::assertSame('1680972743806177', $video->dashVideoId());
    }

    private function lookup(string $permalink): FacebookLiveLookup
    {
        $watch = $this->createMock(FacebookWatchSettings::class);
        $watch->method('embedBroadcast')->willReturn(new FacebookLiveBroadcast($permalink, 'Power 91 on Facebook', true));

        return new FacebookLiveLookup(
            new MockHttpClient(),
            new ArrayAdapter(),
            new NullLogger(),
            $watch,
            '',
            '100063770387140',
            '',
            'page',
        );
    }
}
