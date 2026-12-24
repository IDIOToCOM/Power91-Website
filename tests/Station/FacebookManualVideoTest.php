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

        $http = new MockHttpClient(static function (string $method, string $url) use ($permalink, $file): MockResponse {
            self::assertSame('GET', $method);
            self::assertSame($permalink, $url);

            return new MockResponse('{"browser_native_hd_url":"'.str_replace('/', '\\/', $file).'"}');
        });

        $video = new FacebookManualVideo($http, $this->lookup($permalink), new ArrayAdapter(), '');

        self::assertSame($file, $video->sourceUrl());
    }

    public function testGraphSourceIsUsedWhenThePageTokenCanReadTheFile(): void
    {
        $permalink = 'https://www.facebook.com/100063770387140/videos/1522617019752546/';
        $file = 'https://video.xx.fbcdn.net/v/t42.1790-2/graph.mp4';

        $http = new MockHttpClient(static function (string $method, string $url) use ($file): MockResponse {
            self::assertSame('GET', $method);
            self::assertStringContainsString('graph.facebook.com/v21.0/1522617019752546', $url);

            return new MockResponse(json_encode(['source' => $file], \JSON_THROW_ON_ERROR));
        });

        $video = new FacebookManualVideo($http, $this->lookup($permalink), new ArrayAdapter(), 'page-token');

        self::assertSame($file, $video->sourceUrl());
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
