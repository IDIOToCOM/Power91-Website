<?php

namespace App\Station;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Playable file for a video pasted in Admin → Live.
 * Facebook's plugin refuses some station videos, so the manual player uses a video file.
 * Live broadcasts often expose a DASH manifest instead of an MP4.
 */
final class FacebookManualVideo
{
    private const BROWSER_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly FacebookLiveLookup $facebookLive,
        private readonly CacheInterface $cache,
        #[Autowire('%env(default::FACEBOOK_ACCESS_TOKEN)%')]
        private readonly ?string $accessToken = '',
    ) {
    }

    public function sourceUrl(): ?string
    {
        $playback = $this->playback();

        return 'file' === ($playback['kind'] ?? null) ? $playback['url'] : null;
    }

    public function dashVideoId(): ?string
    {
        $playback = $this->playback();

        return 'dash' === ($playback['kind'] ?? null) ? $playback['videoId'] : null;
    }

    /**
     * @return array{kind: 'file'|'dash', url: ?string, videoId: string}|null
     */
    private function playback(): ?array
    {
        $permalink = $this->facebookLive->manualPermalink();
        $videoId = null !== $permalink ? FacebookLiveLookup::videoIdFromUrl($permalink) : null;
        if (null === $permalink || null === $videoId || '' === $videoId) {
            return null;
        }

        $playback = $this->cache->get('facebook_manual_playback_v3_'.$videoId, function (ItemInterface $item) use ($permalink, $videoId): ?array {
            $resolved = $this->resolvePlayback($permalink, $videoId);
            $item->expiresAfter(null === $resolved ? 30 : 600);

            return $resolved;
        });

        return \is_array($playback) ? $playback : null;
    }

    /**
     * @return array{kind: 'file'|'dash', url: ?string, videoId: string}|null
     */
    private function resolvePlayback(string $permalink, string $videoId): ?array
    {
        $dashId = null;
        foreach ($this->candidateSources($permalink, $videoId) as $source) {
            $kind = $this->classifySource($source);
            if ('file' === $kind) {
                return ['kind' => 'file', 'url' => $source, 'videoId' => $videoId];
            }
            if ('dash' === $kind) {
                $dashId = $videoId;
            }
        }

        if (null !== $dashId) {
            return ['kind' => 'dash', 'url' => null, 'videoId' => $dashId];
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function candidateSources(string $permalink, string $videoId): array
    {
        $sources = [];
        $graph = $this->graphSourceUrl($videoId);
        if (null !== $graph) {
            $sources[] = $graph;
        }
        foreach ($this->publicSourceUrls($permalink) as $source) {
            if (!\in_array($source, $sources, true)) {
                $sources[] = $source;
            }
        }

        return $sources;
    }

    private function graphSourceUrl(string $videoId): ?string
    {
        $token = trim((string) $this->accessToken);
        if ('' === $token) {
            return null;
        }

        try {
            $response = $this->httpClient->request('GET', 'https://graph.facebook.com/v21.0/'.$videoId, [
                'timeout' => 8,
                'query' => [
                    'fields' => 'source',
                    'access_token' => $token,
                ],
            ]);
            $source = $response->toArray(false)['source'] ?? null;
        } catch (\Throwable) {
            return null;
        }

        return $this->allowedSource(\is_string($source) ? $source : null);
    }

    /**
     * @return list<string>
     */
    private function publicSourceUrls(string $permalink): array
    {
        try {
            $html = $this->httpClient->request('GET', $permalink, [
                'timeout' => 12,
                'headers' => [
                    'User-Agent' => self::BROWSER_USER_AGENT,
                    'Accept' => 'text/html',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ],
            ])->getContent(false);
        } catch (\Throwable) {
            return [];
        }

        $sources = [];
        foreach (['browser_native_hd_url', 'browser_native_sd_url', 'dash_manifest_url', 'dash_manifest'] as $key) {
            if (1 !== preg_match('/"'.preg_quote($key, '/').'"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/', $html, $match)) {
                continue;
            }

            $source = $this->allowedSource(stripcslashes($match[1]));
            if (null !== $source) {
                $sources[] = $source;
            }
        }

        return $sources;
    }

    private function classifySource(string $source): ?string
    {
        try {
            $response = $this->httpClient->request('GET', $source, [
                'timeout' => 8,
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0',
                    'Range' => 'bytes=0-255',
                ],
            ]);
            $type = strtolower($response->getHeaders(false)['content-type'][0] ?? '');
            $start = substr($response->getContent(false), 0, 256);
        } catch (\Throwable) {
            return null;
        }

        if (str_contains($type, 'dash') || str_contains($type, 'xml') || str_contains($start, '<MPD')) {
            return 'dash';
        }

        if (str_contains($type, 'video') || str_contains($type, 'mp4') || str_contains($type, 'octet-stream') || str_contains($start, 'ftyp')) {
            return 'file';
        }

        return null;
    }

    private function allowedSource(?string $source): ?string
    {
        if (null === $source || !str_starts_with($source, 'https://')) {
            return null;
        }

        $source = html_entity_decode($source, \ENT_QUOTES);
        $source = str_replace('\\/', '/', $source);

        if (!FacebookHost::isMediaHost(parse_url($source, \PHP_URL_HOST))) {
            return null;
        }

        return $source;
    }
}
