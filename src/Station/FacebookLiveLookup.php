<?php

namespace App\Station;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class FacebookLiveLookup
{
    private const GRAPH_VERSION = 'v21.0';
    private const CACHE_TTL = 30;
    private const BROWSER_USER_AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
        private readonly FacebookWatchSettings $watchSettings,
        #[Autowire('%env(default::FACEBOOK_ACCESS_TOKEN)%')]
        private readonly ?string $accessToken = null,
        #[Autowire('%env(default::FACEBOOK_PAGE_ID)%')]
        private readonly ?string $configuredPageId = null,
        #[Autowire('%env(default::FACEBOOK_VIDEO_URL)%')]
        private readonly ?string $configuredVideoUrl = null,
        #[Autowire('%env(FACEBOOK_LIVE_SOURCE)%')]
        private readonly string $liveSource = 'page',
        #[Autowire('%env(default::FACEBOOK_LIVE_VIDEO_ID)%')]
        private readonly ?string $configuredLiveVideoId = null,
        #[Autowire('%env(default::FACEBOOK_DEMO_LIVE)%')]
        private readonly ?string $demoLive = null,
    ) {
    }

    public function isProfileMode(): bool
    {
        return 'profile' === strtolower(trim($this->liveSource));
    }

    public function pageId(): string
    {
        if ($this->isProfileMode()) {
            return 'me';
        }

        $pageId = trim((string) $this->configuredPageId);

        return '' !== $pageId ? $pageId : StationCatalog::FACEBOOK_PAGE_ID;
    }

    public function pageUrl(): string
    {
        if ($this->isProfileMode()) {
            return 'https://www.facebook.com/';
        }

        return 'https://www.facebook.com/'.$this->pageId();
    }

    public function homepageEmbedSuppressed(): bool
    {
        return $this->watchSettings->homepageEmbedSuppressed();
    }

    /**
     * Official Live Video plugin for the Page /live/ URL. Facebook switches live vs offline inside the iframe.
     */
    public function pageLivePluginEmbedUrl(): string
    {
        return FacebookLiveBroadcast::pluginEmbedUrl(rtrim($this->pageUrl(), '/').'/live/');
    }

    /**
     * Homepage iframe source: admin override, demo video, or always-on Page live plugin.
     */
    public function homepagePluginEmbedUrl(): ?string
    {
        if ($this->isDemoLive()) {
            $permalink = $this->fallbackVideoUrl() ?: StationCatalog::FACEBOOK_VIDEO_URL;

            return FacebookLiveBroadcast::pluginEmbedUrl($permalink);
        }

        $manual = $this->watchSettings->embedBroadcast();
        if ($manual instanceof FacebookLiveBroadcast) {
            return $manual->embedUrl();
        }

        if ($this->homepageEmbedSuppressed()) {
            return null;
        }

        return $this->pageLivePluginEmbedUrl();
    }

    /**
     * A video pasted in Admin → Live. Empty when the homepage should use Embedvid.
     */
    public function manualPluginEmbedUrl(): ?string
    {
        $permalink = $this->manualPermalink();
        if (null === $permalink) {
            return null;
        }

        return FacebookLiveBroadcast::pluginEmbedUrl($permalink);
    }

    public function manualPermalink(): ?string
    {
        if ($this->isDemoLive()) {
            return $this->fallbackVideoUrl() ?: StationCatalog::FACEBOOK_VIDEO_URL;
        }

        return $this->watchSettings->embedBroadcast()?->permalink;
    }

    /**
     * @return array{live: bool, title: string, embedUrl: string, permalink: string}|null
     */
    public function pluginNowPlayingPayload(): ?array
    {
        $embedUrl = $this->homepagePluginEmbedUrl();
        if (null === $embedUrl) {
            return null;
        }

        $manual = $this->watchSettings->embedBroadcast();
        if ($manual instanceof FacebookLiveBroadcast) {
            return $manual->toArray();
        }

        $livePage = rtrim($this->pageUrl(), '/').'/live/';

        return [
            'live' => false,
            'title' => 'Power 91 on Facebook',
            'embedUrl' => $embedUrl,
            'permalink' => $livePage,
        ];
    }

    public function liveVideoId(): string
    {
        return trim((string) $this->configuredLiveVideoId);
    }

    public function isDemoLive(): bool
    {
        return \in_array(strtolower(trim((string) $this->demoLive)), ['1', 'true', 'yes', 'on'], true);
    }

    public function cacheKey(): string
    {
        if ($this->isDemoLive()) {
            return 'facebook_live_demo';
        }

        $videoId = $this->liveVideoId();
        if ('' !== $videoId) {
            return 'facebook_live_video_'.$videoId;
        }

        return $this->isProfileMode()
            ? 'facebook_live_profile_me'
            : 'facebook_live_'.$this->pageId();
    }

    private function accessToken(): string
    {
        return trim((string) $this->accessToken);
    }

    public function fallbackVideoUrl(): string
    {
        return trim((string) $this->configuredVideoUrl);
    }

    public function usesManualVideoEmbed(): bool
    {
        return '' === $this->accessToken() && '' !== $this->fallbackVideoUrl();
    }

    public function current(): ?FacebookLiveBroadcast
    {
        if (!$this->isProfileMode()) {
            $pageId = $this->pageId();
            if ('' === $pageId) {
                return null;
            }
        }

        $graphTarget = $this->isProfileMode() ? 'me' : $this->pageId();

        return $this->cache->get($this->cacheKey(), function (ItemInterface $item) use ($graphTarget): ?FacebookLiveBroadcast {
            $item->expiresAfter(self::CACHE_TTL);

            if ($this->isDemoLive()) {
                $permalink = $this->fallbackVideoUrl();
                if ('' === $permalink) {
                    $permalink = StationCatalog::FACEBOOK_VIDEO_URL;
                }

                return new FacebookLiveBroadcast($permalink, 'Demo Facebook video', true);
            }

            $needsHtmlFallback = '' === $this->accessToken();

            if ($needsHtmlFallback) {
                $manual = $this->watchSettings->embedBroadcast();
                if ($manual instanceof FacebookLiveBroadcast) {
                    return $manual;
                }
                if ($this->watchSettings->homepageEmbedSuppressed()) {
                    return null;
                }
            }

            if ('' !== $this->accessToken()) {
                $videoId = $this->liveVideoId();
                if ('' !== $videoId) {
                    $fromId = $this->fromLiveVideoId($videoId);
                    if ($fromId instanceof FacebookLiveBroadcast) {
                        return $fromId;
                    }
                    if (false === $fromId) {
                        return null;
                    }

                    $permalink = $this->fallbackVideoUrl();
                    if ('' === $permalink) {
                        $permalink = 'https://www.facebook.com/watch/?v='.$videoId;
                    }

                    return new FacebookLiveBroadcast($permalink, 'Facebook Live', false);
                }

                if ($this->isProfileMode()) {
                    $fromLiveVideos = $this->fromLiveVideos($graphTarget);
                    if ($fromLiveVideos instanceof FacebookLiveBroadcast) {
                        return $fromLiveVideos;
                    }
                    if (false === $fromLiveVideos) {
                        $fromVideos = $this->fromUserVideos();
                        if ($fromVideos instanceof FacebookLiveBroadcast) {
                            return $fromVideos;
                        }

                        return false === $fromVideos ? null : $this->fromPublicPage();
                    }

                    $fromVideos = $this->fromUserVideos();
                    if ($fromVideos instanceof FacebookLiveBroadcast) {
                        return $fromVideos;
                    }
                    if (false === $fromVideos) {
                        return null;
                    }

                    return null;
                }

                $fromPageVideos = $this->fromPageVideos($graphTarget);
                if ($fromPageVideos instanceof FacebookLiveBroadcast) {
                    return $fromPageVideos;
                }
                if (false === $fromPageVideos) {
                    return null;
                }

                $fromLiveVideos = $this->fromLiveVideos($graphTarget);
                if ($fromLiveVideos instanceof FacebookLiveBroadcast) {
                    return $fromLiveVideos;
                }
                if (false === $fromLiveVideos) {
                    return null;
                }

                $needsHtmlFallback = true;
            }

            if (!$this->isProfileMode() && $needsHtmlFallback) {
                return $this->fromPublicPage();
            }

            return null;
        });
    }

    /**
     * @return list<string>
     */
    private function publicFetchUrls(): array
    {
        if ($this->isProfileMode()) {
            return [];
        }

        $id = rawurlencode($this->pageId());

        return [
            $this->pageUrl(),
            'https://www.facebook.com/'.$id.'/live/',
            'https://mbasic.facebook.com/'.$id.'/live/',
        ];
    }

    private function fromPublicPage(): ?FacebookLiveBroadcast
    {
        foreach ($this->publicFetchUrls() as $url) {
            $broadcast = $this->broadcastFromPublicUrl($url);
            if ($broadcast instanceof FacebookLiveBroadcast) {
                return $broadcast;
            }
        }

        return null;
    }

    private function broadcastFromPublicUrl(string $url): ?FacebookLiveBroadcast
    {
        $requestedLivePath = str_contains(strtolower($url), '/live');

        try {
            $response = $this->httpClient->request('GET', $url, [
                'headers' => [
                    'User-Agent' => self::BROWSER_USER_AGENT,
                    'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ],
                'max_redirects' => 5,
                'timeout' => 5,
                'max_duration' => 6,
            ]);
            $finalUrl = (string) $response->getInfo('url');
            if ($this->isLoginWall($finalUrl)) {
                return null;
            }
            $html = $response->getContent(false);
        } catch (ExceptionInterface $exception) {
            $this->logger->warning('Facebook Page live HTML lookup errored.', [
                'url' => $url,
                'exception' => $exception,
            ]);

            return null;
        }

        $candidates = array_merge([$finalUrl], $this->metadataUrls($html));
        foreach ($candidates as $candidate) {
            if ($this->isLoginWall($candidate)) {
                return null;
            }
        }

        $liveContext = $requestedLivePath
            || $this->urlSuggestsLive($finalUrl)
            || $this->htmlSuggestsLiveBroadcast($html);

        foreach ($candidates as $candidate) {
            if ($this->isVideosTab($candidate) && !$liveContext) {
                continue;
            }
            $videoId = $this->videoIdFromUrl($candidate);
            if (null === $videoId || $this->isOfflineFallbackVideo($videoId)) {
                continue;
            }

            $candidateLive = $liveContext || $this->urlSuggestsLive($candidate);
            if (!$candidateLive) {
                continue;
            }

            return new FacebookLiveBroadcast(
                'https://www.facebook.com/watch/?v='.$videoId,
                'Live on Facebook',
                true,
            );
        }

        return null;
    }

    private function isLoginWall(string $url): bool
    {
        $path = strtolower((string) (parse_url(html_entity_decode(trim($url), \ENT_QUOTES), \PHP_URL_PATH) ?? ''));

        return str_contains($path, '/login') || str_ends_with($path, 'login.php');
    }

    private function isVideosTab(string $url): bool
    {
        $path = strtolower(rtrim((string) (parse_url(html_entity_decode(trim($url), \ENT_QUOTES), \PHP_URL_PATH) ?? ''), '/'));

        return str_ends_with($path, '/videos') && !preg_match('#/videos/\d+#', $path);
    }

    private function urlSuggestsLive(string $url): bool
    {
        $decoded = html_entity_decode(trim($url), \ENT_QUOTES);
        $lower = strtolower($decoded);

        if (str_contains($lower, 'live_videos')) {
            return true;
        }

        if (preg_match('#/live(?:/|$|\?)#', $lower)) {
            return true;
        }

        if (1 === preg_match('~[?&]v=(\d+)~', $decoded) && str_contains($lower, '/watch')) {
            return true;
        }

        return false;
    }

    private function htmlSuggestsLiveBroadcast(string $html): bool
    {
        if (preg_match('/\b(?:LIVE NOW|>LIVE<|"LIVE"|is live now|watching live)\b/i', $html)) {
            return true;
        }

        return str_contains(strtolower($html), 'live_videos');
    }

    /**
     * @return list<string>
     */
    private function metadataUrls(string $html): array
    {
        $urls = [];
        if (preg_match_all('#<meta\b[^>]*>#i', $html, $tags)) {
            foreach ($tags[0] as $tag) {
                if (1 !== preg_match('#\bproperty\s*=\s*["\']og:url["\']#i', $tag)) {
                    continue;
                }
                if (1 === preg_match('#\bcontent\s*=\s*["\']([^"\']+)["\']#i', $tag, $content)) {
                    $urls[] = html_entity_decode($content[1], \ENT_QUOTES);
                }
            }
        }
        if (preg_match_all('#<link\b[^>]*>#i', $html, $tags)) {
            foreach ($tags[0] as $tag) {
                if (1 !== preg_match('#\brel\s*=\s*["\']canonical["\']#i', $tag)) {
                    continue;
                }
                if (1 === preg_match('#\bhref\s*=\s*["\']([^"\']+)["\']#i', $tag, $href)) {
                    $urls[] = html_entity_decode($href[1], \ENT_QUOTES);
                }
            }
        }

        return $urls;
    }

    public static function isGraphLiveStatus(string $status): bool
    {
        return \in_array(strtoupper(trim($status)), ['LIVE', 'LIVE_NOW'], true);
    }

    public static function videoIdFromUrl(string $url): ?string
    {
        $url = trim(html_entity_decode($url, \ENT_QUOTES));
        $host = strtolower((string) (parse_url($url, \PHP_URL_HOST) ?? ''));
        if ('' === $url || !str_ends_with($host, 'facebook.com')) {
            return null;
        }

        if (1 === preg_match('#/videos/(\d+)#', $url, $match)) {
            return $match[1];
        }
        if (1 === preg_match('~video\.php\?[^#\s]*\bv=(\d+)~', $url, $match)) {
            return $match[1];
        }
        if (1 === preg_match('~(?:watch/?\?|[?&])v=(\d+)~', $url, $match)) {
            return $match[1];
        }

        return null;
    }

    private function isOfflineFallbackVideo(string $videoId): bool
    {
        foreach ([$this->fallbackVideoUrl(), StationCatalog::FACEBOOK_VIDEO_URL] as $url) {
            if ('' !== $url && $videoId === self::videoIdFromUrl($url)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return FacebookLiveBroadcast|false|null False means Graph confirmed the video is not live.
     */
    private function fromLiveVideoId(string $videoId): FacebookLiveBroadcast|false|null
    {
        try {
            $response = $this->httpClient->request('GET', sprintf('https://graph.facebook.com/%s/%s', self::GRAPH_VERSION, rawurlencode($videoId)), [
                'query' => [
                    'fields' => 'id,title,permalink_url,status,live_status',
                    'access_token' => $this->accessToken(),
                ],
                'timeout' => 4,
            ]);

            /** @var array{error?: array{message?: string, code?: int}, id?: string, title?: string, permalink_url?: string, status?: string, live_status?: string} $payload */
            $payload = $response->toArray(false);

            if ($response->getStatusCode() >= 400) {
                $this->logger->warning('Facebook Live video lookup failed.', [
                    'status' => $response->getStatusCode(),
                    'error' => $payload['error']['message'] ?? 'unknown',
                    'code' => $payload['error']['code'] ?? null,
                ]);

                return null;
            }

            $status = (string) ($payload['live_status'] ?? $payload['status'] ?? '');
            if (!self::isGraphLiveStatus($status)) {
                return false;
            }

            $permalink = $this->absoluteFacebookUrl((string) ($payload['permalink_url'] ?? ''));
            if (null === $permalink) {
                $permalink = 'https://www.facebook.com/watch/?v='.$videoId;
            }

            $title = trim((string) ($payload['title'] ?? ''));

            return new FacebookLiveBroadcast(
                $permalink,
                '' !== $title ? $title : 'Live on Facebook',
                true,
            );
        } catch (ExceptionInterface|\JsonException|\InvalidArgumentException $exception) {
            $this->logger->warning('Facebook Live video lookup errored.', ['exception' => $exception]);

            return null;
        }
    }

    /**
     * Page mode: /{page-id}/videos with live_status (no live-video-api review).
     *
     * @return FacebookLiveBroadcast|false|null
     */
    private function fromPageVideos(string $pageId): FacebookLiveBroadcast|false|null
    {
        return $this->fromGraphVideosList(
            sprintf('https://graph.facebook.com/%s/%s/videos', self::GRAPH_VERSION, rawurlencode($pageId)),
            'Facebook Page /videos lookup',
        );
    }

    /**
     * Personal timeline lives often do not appear on /live_videos. /me/videos + live_status can.
     *
     * @return FacebookLiveBroadcast|false|null
     */
    private function fromUserVideos(): FacebookLiveBroadcast|false|null
    {
        return $this->fromGraphVideosList(
            sprintf('https://graph.facebook.com/%s/me/videos', self::GRAPH_VERSION),
            'Facebook /me/videos lookup',
            ['type' => 'uploaded'],
        );
    }

    /**
     * @param array<string, scalar> $extraQuery
     *
     * @return FacebookLiveBroadcast|false|null
     */
    private function fromGraphVideosList(string $url, string $logLabel, array $extraQuery = []): FacebookLiveBroadcast|false|null
    {
        try {
            $response = $this->httpClient->request('GET', $url, [
                'query' => array_merge([
                    'fields' => 'id,title,live_status,permalink_url',
                    'limit' => 15,
                    'access_token' => $this->accessToken(),
                ], $extraQuery),
                'timeout' => 4,
            ]);

            /** @var array{error?: array{message?: string, code?: int}, data?: list<array{id?: string, title?: string, live_status?: string, permalink_url?: string}>} $payload */
            $payload = $response->toArray(false);

            if ($response->getStatusCode() >= 400) {
                $this->logger->warning($logLabel.' failed.', [
                    'status' => $response->getStatusCode(),
                    'error' => $payload['error']['message'] ?? 'unknown',
                    'code' => $payload['error']['code'] ?? null,
                ]);

                return null;
            }

            return $this->broadcastFromGraphVideoRows($payload['data'] ?? []);
        } catch (ExceptionInterface|\JsonException|\InvalidArgumentException $exception) {
            $this->logger->warning($logLabel.' errored.', ['exception' => $exception]);

            return null;
        }
    }

    /**
     * Optional fallback when /videos is unavailable; may require live-video-api review.
     *
     * @return FacebookLiveBroadcast|false|null
     */
    private function fromLiveVideos(string $target): FacebookLiveBroadcast|false|null
    {
        try {
            $response = $this->httpClient->request('GET', sprintf('https://graph.facebook.com/%s/%s/live_videos', self::GRAPH_VERSION, rawurlencode($target)), [
                'query' => [
                    'broadcast_status' => ['LIVE'],
                    'fields' => 'id,title,permalink_url,status',
                    'access_token' => $this->accessToken(),
                ],
                'timeout' => 4,
            ]);

            /** @var array{error?: array{message?: string, type?: string, code?: int}, data?: list<array{title?: string, permalink_url?: string, status?: string}>} $payload */
            $payload = $response->toArray(false);

            if ($response->getStatusCode() >= 400) {
                $this->logger->warning('Facebook Live /live_videos lookup failed.', [
                    'status' => $response->getStatusCode(),
                    'error' => $payload['error']['message'] ?? 'unknown',
                    'code' => $payload['error']['code'] ?? null,
                ]);

                return null;
            }

            foreach ($payload['data'] ?? [] as $video) {
                if (!\is_array($video)) {
                    continue;
                }
                $status = strtoupper(trim((string) ($video['status'] ?? 'LIVE')));
                if (!self::isGraphLiveStatus($status)) {
                    continue;
                }

                $permalink = $this->absoluteFacebookUrl((string) ($video['permalink_url'] ?? ''));
                if (null === $permalink) {
                    continue;
                }

                $title = trim((string) ($video['title'] ?? ''));

                return new FacebookLiveBroadcast(
                    $permalink,
                    '' !== $title ? $title : 'Power 91 on Facebook Live',
                    true,
                );
            }

            return false;
        } catch (ExceptionInterface|\JsonException|\InvalidArgumentException $exception) {
            $this->logger->warning('Facebook Live /live_videos lookup errored.', ['exception' => $exception]);

            return null;
        }
    }

    /**
     * @param list<array{id?: string, title?: string, live_status?: string, permalink_url?: string}> $rows
     */
    private function broadcastFromGraphVideoRows(array $rows): FacebookLiveBroadcast|false
    {
        foreach ($rows as $video) {
            if (!self::isGraphLiveStatus((string) ($video['live_status'] ?? ''))) {
                continue;
            }

            $permalink = $this->absoluteFacebookUrl((string) ($video['permalink_url'] ?? ''));
            $id = trim((string) ($video['id'] ?? ''));
            if (null === $permalink && '' !== $id) {
                $permalink = 'https://www.facebook.com/watch/?v='.$id;
            }
            if (null === $permalink) {
                continue;
            }

            $title = trim((string) ($video['title'] ?? ''));

            return new FacebookLiveBroadcast(
                $permalink,
                '' !== $title ? $title : 'Live on Facebook',
                true,
            );
        }

        return false;
    }

    private function absoluteFacebookUrl(string $url): ?string
    {
        $url = trim($url);
        if ('' === $url) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            $url = 'https://www.facebook.com'.$url;
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!\in_array($host, ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'mbasic.facebook.com', 'web.facebook.com'], true)) {
            return null;
        }

        if (!str_starts_with((string) ($parts['scheme'] ?? ''), 'https')) {
            return null;
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? '?'.$parts['query'] : '';

        return 'https://'.$host.$path.$query;
    }
}