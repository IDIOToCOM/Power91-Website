<?php

namespace App\Station;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Playable file for a video pasted in Admin → Live.
 * Facebook's plugin refuses some station videos, so the manual player uses a video file.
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
        $permalink = $this->facebookLive->manualPermalink();
        $videoId = null !== $permalink ? FacebookLiveLookup::videoIdFromUrl($permalink) : null;
        if (null === $permalink || null === $videoId || '' === $videoId) {
            return null;
        }

        return $this->cache->get('facebook_manual_source_v2_'.$videoId, function (ItemInterface $item) use ($permalink, $videoId): ?string {
            $source = $this->graphSourceUrl($videoId) ?? $this->publicSourceUrl($permalink);
            $item->expiresAfter(null === $source ? 30 : 600);

            return $source;
        });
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

    private function publicSourceUrl(string $permalink): ?string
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
            return null;
        }

        foreach (['browser_native_hd_url', 'browser_native_sd_url'] as $key) {
            if (1 !== preg_match('/"'.preg_quote($key, '/').'"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/', $html, $match)) {
                continue;
            }

            $source = $this->allowedSource(stripcslashes($match[1]));
            if (null !== $source) {
                return $source;
            }
        }

        return null;
    }

    private function allowedSource(?string $source): ?string
    {
        if (null === $source || !str_starts_with($source, 'https://')) {
            return null;
        }

        $host = strtolower((string) parse_url($source, \PHP_URL_HOST));
        if (!str_ends_with($host, 'fbcdn.net') && !str_ends_with($host, 'facebook.com')) {
            return null;
        }

        return $source;
    }
}
