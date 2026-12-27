<?php

namespace App\Tests\Station;

use App\Station\FacebookLiveStream;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;

final class FacebookLiveStreamTest extends TestCase
{
    public function testManifestSegmentUrlsAreRewrittenToTheSiteProxy(): void
    {
        $stream = new FacebookLiveStream(new MockHttpClient(), new ArrayAdapter());
        $manifest = '<MPD><SegmentTemplate initialization="../dash-lp-md-v/clip-init.m4v?ms=1" media="../dash-lp-md-v/clip-$Time$.m4v"/></MPD>';

        $rewritten = $stream->rewriteManifest(
            $manifest,
            'https://video.xx.fbcdn.net/live/dash/manifest.mpd',
            '4722047091450068',
        );

        self::assertStringContainsString('/facebook-live-stream/4722047091450068/file?u=', $rewritten);
        self::assertStringContainsString(rawurlencode('https://video.xx.fbcdn.net/live/dash-lp-md-v/clip-init.m4v?ms=1'), $rewritten);
        self::assertStringContainsString('$Time$', $rewritten);
        self::assertStringNotContainsString('%24Time%24', $rewritten);
        self::assertStringNotContainsString('initialization="../', $rewritten);
    }

    public function testLiveClockIsAlignedToTheSegmentTimeline(): void
    {
        $stream = new FacebookLiveStream(new MockHttpClient(), new ArrayAdapter());
        $manifest = '<MPD availabilityStartTime="2026-12-24T00:01:59-08:00" publishTime="2026-12-24T00:01:59-08:00" minimumUpdatePeriod="PT1S" currentServerTimeMs="1798100239377"><SegmentTemplate timescale="1000"><SegmentTimeline><S t="4526582" d="2000"/><S t="4528582" d="2000"/></SegmentTimeline></SegmentTemplate></MPD>';

        $aligned = $stream->alignLiveClock($manifest);

        self::assertStringContainsString('availabilityStartTime="2026-12-24T07:01:48.795Z"', $aligned);
        self::assertStringContainsString('publishTime="2026-12-24T08:17:19.377Z"', $aligned);
        self::assertStringContainsString('minimumUpdatePeriod="PT2S"', $aligned);
        self::assertStringNotContainsString('availabilityStartTime="2026-12-24T00:01:59-08:00"', $aligned);
    }

    public function testPhoneManifestKeepsTheSmallVideoAndDropsCaptions(): void
    {
        $stream = new FacebookLiveStream(new MockHttpClient(), new ArrayAdapter());
        $manifest = '<MPD><AdaptationSet><Representation height="360" id="sd"></Representation><Representation height="720" id="hd"></Representation></AdaptationSet><AdaptationSet mimeType="application/mp4"><Role schemeIdUri="urn:mpeg:dash:role:2011" value="subtitle"/><Representation id="text-default"></Representation></AdaptationSet></MPD>';

        $simple = $stream->simplifyPhoneManifest($manifest);

        self::assertStringContainsString('id="sd"', $simple);
        self::assertStringNotContainsString('id="hd"', $simple);
        self::assertStringNotContainsString('text-default', $simple);
    }

    public function testOnlyFacebookMediaHostsCanBeProxied(): void
    {
        $stream = new FacebookLiveStream(new MockHttpClient(), new ArrayAdapter());

        self::assertSame(
            'https://video.xx.fbcdn.net/live/clip.m4v',
            $stream->allowedSegment('https://video.xx.fbcdn.net/live/clip.m4v'),
        );
        self::assertNull($stream->allowedSegment('https://example.com/clip.m4v'));
        self::assertNull($stream->allowedSegment('https://evilfacebook.com/clip.m4v'));
        self::assertNull($stream->allowedSegment('https://fbcdn.net.example/clip.m4v'));
    }
}
