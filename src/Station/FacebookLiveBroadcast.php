<?php

namespace App\Station;

final readonly class FacebookLiveBroadcast
{
    public function __construct(
        public string $permalink,
        public string $title,
        public bool $detectedLive,
    ) {
    }

    public function embedUrl(): string
    {
        return self::pluginEmbedUrl($this->permalink);
    }

    public static function pluginEmbedUrl(string $href): string
    {
        return 'https://www.facebook.com/plugins/video.php?'.http_build_query([
            'href' => $href,
            'show_text' => 'false',
            'width' => 960,
            'autoplay' => 'true',
        ], '', '&', \PHP_QUERY_RFC3986);
    }

    /**
     * Keep the Page from the pasted link. Rewriting it onto another Page makes Facebook hide the video.
     */
    public static function permalinkFrom(string $url): ?string
    {
        $url = trim(html_entity_decode($url, \ENT_QUOTES));
        $host = parse_url($url, \PHP_URL_HOST);
        if (!FacebookHost::isPageHost(\is_string($host) ? $host : null)) {
            return null;
        }

        if (1 === preg_match('~facebook\.com/([^/?#]+)/videos/(\d+)~', $url, $match)) {
            return 'https://www.facebook.com/'.$match[1].'/videos/'.$match[2].'/';
        }

        if (1 === preg_match('#[?&]v=(\d+)#', $url, $match)) {
            return 'https://www.facebook.com/watch/?v='.$match[1];
        }

        return null;
    }

    /**
     * @return array{live: bool, title: string, embedUrl: string, permalink: string}
     */
    public function toArray(): array
    {
        return [
            'live' => $this->detectedLive,
            'title' => $this->title,
            'embedUrl' => $this->embedUrl(),
            'permalink' => $this->permalink,
        ];
    }
}
