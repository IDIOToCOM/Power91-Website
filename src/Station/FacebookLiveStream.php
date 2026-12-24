<?php

namespace App\Station;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Playable live stream for iPhone, where the Facebook embed will not play inline.
 */
final class FacebookLiveStream
{
    private const BROWSER_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
    ) {
    }

    public function manifestUrl(string $videoId): ?string
    {
        if (1 !== preg_match('/^\d+$/', $videoId)) {
            return null;
        }

        return $this->cache->get('facebook_live_manifest_'.$videoId, function (ItemInterface $item) use ($videoId): ?string {
            $source = $this->publicManifestUrl($videoId);
            $item->expiresAfter(null === $source ? 15 : 20);

            return $source;
        });
    }

    public function rewrittenManifest(string $videoId): ?string
    {
        $cached = $this->cache->get('facebook_live_mpd_'.$videoId, function (ItemInterface $item) use ($videoId): ?string {
            $item->expiresAfter(2);

            return $this->buildManifest($videoId);
        });

        return \is_string($cached) ? $cached : null;
    }

    private function buildManifest(string $videoId): ?string
    {
        $manifestUrl = $this->manifestUrl($videoId);
        if (null === $manifestUrl) {
            return null;
        }

        try {
            $body = $this->httpClient->request('GET', $manifestUrl, [
                'timeout' => 12,
                'headers' => ['User-Agent' => 'Mozilla/5.0'],
            ])->getContent(false);
        } catch (\Throwable) {
            return null;
        }

        if (!str_contains($body, '<MPD')) {
            return null;
        }

        return $this->alignLiveClock($this->simplifyPhoneManifest($this->rewriteManifest($body, $manifestUrl, $videoId)));
    }

    public function allowedSegment(?string $url): ?string
    {
        if (null === $url || !str_starts_with($url, 'https://')) {
            return null;
        }

        $host = strtolower((string) parse_url($url, \PHP_URL_HOST));
        if (!str_ends_with($host, 'fbcdn.net') && !str_ends_with($host, 'facebook.com')) {
            return null;
        }

        return $url;
    }

    public function rewriteManifest(string $body, string $manifestUrl, string $videoId): string
    {
        return (string) preg_replace_callback(
            '/\b(initialization|media|FBPredictedMedia)="([^"]+)"/',
            function (array $match) use ($manifestUrl, $videoId): string {
                $absolute = $this->absoluteUrl($manifestUrl, html_entity_decode($match[2], \ENT_QUOTES));
                $allowed = $this->allowedSegment($absolute);
                if (null === $allowed) {
                    return $match[0];
                }

                $proxy = '/facebook-live-stream/'.$videoId.'/file?u='.$this->encodeSegmentUrl($allowed);

                return $match[1].'="'.htmlspecialchars($proxy, \ENT_QUOTES).'"';
            },
            $body,
        );
    }

    /**
     * Facebook live manifests number segments from the broadcast start, while
     * availabilityStartTime is only the recent window. dash.js then seeks to a
     * wall-clock time that has no segments, which leaves iPhone on a black frame.
     */
    public function alignLiveClock(string $body): string
    {
        if (1 !== preg_match('/currentServerTimeMs="(\d+)"/', $body, $serverMatch)) {
            return $body;
        }

        $maxEndMs = $this->latestSegmentEndMs($body);
        if ($maxEndMs <= 0) {
            return $body;
        }

        $astMs = ((int) $serverMatch[1]) - $maxEndMs;
        $seconds = intdiv($astMs, 1000);
        $millis = $astMs % 1000;
        if ($millis < 0) {
            --$seconds;
            $millis += 1000;
        }

        $stamp = gmdate('Y-m-d\TH:i:s', $seconds).sprintf('.%03dZ', $millis);
        if (1 === preg_match('/\bavailabilityStartTime="[^"]*"/', $body)) {
            $body = (string) preg_replace('/\bavailabilityStartTime="[^"]*"/', 'availabilityStartTime="'.$stamp.'"', $body, 1);
        } else {
            $body = (string) preg_replace('/<MPD\b/', '<MPD availabilityStartTime="'.$stamp.'"', $body, 1);
        }

        $serverMs = (int) $serverMatch[1];
        $publish = gmdate('Y-m-d\TH:i:s', intdiv($serverMs, 1000)).sprintf('.%03dZ', $serverMs % 1000);
        if (1 === preg_match('/\bpublishTime="[^"]*"/', $body)) {
            $body = (string) preg_replace('/\bpublishTime="[^"]*"/', 'publishTime="'.$publish.'"', $body, 1);
        }
        if (1 === preg_match('/\bminimumUpdatePeriod="[^"]*"/', $body)) {
            $body = (string) preg_replace('/\bminimumUpdatePeriod="[^"]*"/', 'minimumUpdatePeriod="PT2S"', $body, 1);
        }

        return $body;
    }

    public function simplifyPhoneManifest(string $body): string
    {
        $body = (string) preg_replace('/<AdaptationSet\b[^>]*>\s*<Role\b[^>]*value="subtitle"[^>]*>.*?<\/AdaptationSet>/s', '', $body);
        $body = (string) preg_replace('/<AdaptationSet\b[^>]*mimeType="application\/mp4"[^>]*>.*?<\/AdaptationSet>/s', '', $body);

        return (string) preg_replace_callback(
            '/<Representation\b([^>]*)>.*?<\/Representation>/s',
            static function (array $match): string {
                if (1 === preg_match('/\bheight="(\d+)"/', $match[1], $height) && (int) $height[1] > 360) {
                    return '';
                }

                return $match[0];
            },
            $body,
        );
    }

    private function encodeSegmentUrl(string $url): string
    {
        return str_replace(
            ['%24Time%24', '%24Number%24', '%24Bandwidth%24', '%24RepresentationID%24', '%24SubNumber%24'],
            ['$Time$', '$Number$', '$Bandwidth$', '$RepresentationID$', '$SubNumber$'],
            rawurlencode($url),
        );
    }

    private function latestSegmentEndMs(string $body): int
    {
        if (!preg_match_all('/<SegmentTemplate\b([^>]*)>(.*?)<\/SegmentTemplate>/s', $body, $templates, \PREG_SET_ORDER)) {
            return 0;
        }

        $maxEndMs = 0;
        foreach ($templates as $template) {
            $timescale = 1;
            if (1 === preg_match('/\btimescale="(\d+)"/', $template[1], $scaleMatch)) {
                $timescale = max(1, (int) $scaleMatch[1]);
            }
            if (!preg_match_all('/<S\b([^>]*)\/?>/', $template[2], $segments, \PREG_SET_ORDER)) {
                continue;
            }

            $cursor = 0;
            foreach ($segments as $segment) {
                $attrs = $segment[1];
                $duration = 1 === preg_match('/\bd="(\d+)"/', $attrs, $durationMatch) ? (int) $durationMatch[1] : 0;
                $repeat = 1 === preg_match('/\br="(\d+)"/', $attrs, $repeatMatch) ? (int) $repeatMatch[1] : 0;
                if (1 === preg_match('/\bt="(\d+)"/', $attrs, $timeMatch)) {
                    $cursor = (int) $timeMatch[1];
                }
                $cursor += $duration * ($repeat + 1);
                $endMs = (int) round($cursor * 1000 / $timescale);
                if ($endMs > $maxEndMs) {
                    $maxEndMs = $endMs;
                }
            }
        }

        return $maxEndMs;
    }

    private function publicManifestUrl(string $videoId): ?string
    {
        try {
            $html = $this->httpClient->request('GET', 'https://www.facebook.com/watch/?v='.$videoId, [
                'timeout' => 12,
                'headers' => [
                    'User-Agent' => self::BROWSER_USER_AGENT,
                    'Accept' => 'text/html',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ],
            ])->getContent(false);
        } catch (\Throwable) {
            return null;
        }

        foreach (['browser_native_hd_url', 'browser_native_sd_url'] as $key) {
            if (1 !== preg_match('/"'.preg_quote($key, '/').'"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/', $html, $match)) {
                continue;
            }

            $source = $this->allowedSegment(stripcslashes($match[1]));
            if (null !== $source) {
                return $source;
            }
        }

        return null;
    }

    private function absoluteUrl(string $base, string $reference): string
    {
        if (str_starts_with($reference, 'https://')) {
            return $reference;
        }

        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $path = $parts['path'] ?? '/';
        if (str_starts_with($reference, '/')) {
            $resolved = $reference;
        } else {
            $resolved = preg_replace('#/[^/]*$#', '/', $path).$reference;
        }

        $segments = [];
        foreach (explode('/', (string) $resolved) as $segment) {
            if ('' === $segment || '.' === $segment) {
                continue;
            }
            if ('..' === $segment) {
                array_pop($segments);
                continue;
            }
            $segments[] = $segment;
        }

        $query = '';
        $hashless = $reference;
        if (str_contains($reference, '?') && !str_starts_with($reference, 'https://')) {
            [$hashless, $query] = explode('?', $reference, 2);
            $query = '?'.$query;
            $segments = [];
            $joined = str_starts_with($hashless, '/') ? $hashless : preg_replace('#/[^/]*$#', '/', $path).$hashless;
            foreach (explode('/', $joined) as $segment) {
                if ('' === $segment || '.' === $segment) {
                    continue;
                }
                if ('..' === $segment) {
                    array_pop($segments);
                    continue;
                }
                $segments[] = $segment;
            }
        }

        return $scheme.'://'.$host.'/'.implode('/', $segments).$query;
    }
}
