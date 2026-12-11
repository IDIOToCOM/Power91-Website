<?php

namespace App\Station;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Playable file for a video pasted in Admin → Live.
 * Facebook's plugin refuses some station videos, so the manual player uses the file Facebook gives the Page.
 */
final class FacebookManualVideo
{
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
        $token = trim((string) $this->accessToken);
        if (null === $videoId || '' === $videoId || '' === $token) {
            return null;
        }

        return $this->cache->get('facebook_manual_source_'.$videoId, function (ItemInterface $item) use ($videoId, $token): ?string {
            $item->expiresAfter(600);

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
                $item->expiresAfter(30);

                return null;
            }

            if (!\is_string($source) || !str_starts_with($source, 'https://')) {
                $item->expiresAfter(30);

                return null;
            }

            $host = strtolower((string) parse_url($source, \PHP_URL_HOST));
            if (!str_ends_with($host, 'fbcdn.net') && !str_ends_with($host, 'facebook.com')) {
                return null;
            }

            return $source;
        });
    }
}
