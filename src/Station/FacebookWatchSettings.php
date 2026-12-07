<?php

namespace App\Station;

use App\Entity\BoardSetting;
use App\Repository\BoardSettingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class FacebookWatchSettings
{
    public const KEY_ENABLED = 'facebook_watch_enabled';
    public const KEY_URL = 'facebook_watch_url';
    public const KEY_LABEL = 'facebook_watch_label';

    public const DEFAULT_LABEL = 'Watch live on Facebook';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly BoardSettingRepository $settings,
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
    ) {
    }

    /**
     * @return array{enabled: bool, url: string, label: string}
     */
    public function read(): array
    {
        if (!$this->storageReady()) {
            return $this->defaults();
        }

        $enabled = $this->settings->getValue(self::KEY_ENABLED);
        $url = $this->settings->getValue(self::KEY_URL);
        $label = $this->settings->getValue(self::KEY_LABEL);

        if (null === $enabled && null === $url && null === $label) {
            return $this->defaults();
        }

        return [
            'enabled' => $this->toBool($enabled ?? '1'),
            'url' => '' !== trim((string) $url) ? trim((string) $url) : $this->defaultUrl(),
            'label' => '' !== trim((string) $label) ? trim((string) $label) : self::DEFAULT_LABEL,
        ];
    }

    /**
     * @return array{url: string, label: string}|null
     */
    public function publicLink(): ?array
    {
        $config = $this->read();
        if (!$config['enabled']) {
            return null;
        }

        return [
            'url' => $config['url'],
            'label' => $config['label'],
        ];
    }

    /**
     * A public video permalink the homepage player can embed.
     * Share links are followed once so /share/v/... becomes /videos/{id}/.
     */
    public function permalinkFor(string $url): ?string
    {
        return $this->embeddablePermalink(trim($url));
    }

    public function hasActiveManualEmbed(): bool
    {
        return $this->embedBroadcast() instanceof FacebookLiveBroadcast;
    }

    /**
     * Staff chose Remove from homepage — skip .env fallback video embeds too.
     */
    public function homepageEmbedSuppressed(): bool
    {
        if (!$this->storageReady()) {
            return false;
        }

        $enabled = $this->settings->getValue(self::KEY_ENABLED);

        return null !== $enabled && !$this->toBool((string) $enabled);
    }

    public function embedBroadcast(): ?FacebookLiveBroadcast
    {
        $config = $this->read();
        if (!$config['enabled']) {
            return null;
        }

        $permalink = $this->embeddablePermalink($config['url']);
        if (null === $permalink) {
            return null;
        }

        return new FacebookLiveBroadcast($permalink, 'Power 91 on Facebook', true);
    }

  /**
   * @param array{enabled: bool, url: string, label: string} $data
   */
    public function save(array $data): void
    {
        if (!$this->storageReady()) {
            throw new \RuntimeException('Studio settings storage is not ready. Run doctrine:migrations:migrate.');
        }

        $this->upsert(self::KEY_ENABLED, $data['enabled'] ? '1' : '0');
        $this->upsert(self::KEY_URL, trim($data['url']));
        $this->upsert(self::KEY_LABEL, trim($data['label']));
        $this->entityManager->flush();
    }

    private function upsert(string $key, string $value): void
    {
        $row = $this->settings->find($key);
        if (!$row instanceof BoardSetting) {
            $row = new BoardSetting($key);
            $this->entityManager->persist($row);
        }
        $row->setValue($value);
    }

    private function storageReady(): bool
    {
        try {
            return $this->entityManager->getConnection()->createSchemaManager()->tablesExist(['board_setting']);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return array{enabled: bool, url: string, label: string}
     */
    private function defaults(): array
    {
        return [
            'enabled' => false,
            'url' => '',
            'label' => self::DEFAULT_LABEL,
        ];
    }

    private function defaultUrl(): string
    {
        return 'https://www.facebook.com/'.StationCatalog::FACEBOOK_PAGE_ID;
    }

    private function embeddablePermalink(string $url): ?string
    {
        $direct = $this->videoPermalink($url);
        if (null !== $direct) {
            return $direct;
        }

        if (!str_contains($url, '/share/')) {
            return null;
        }

        $cacheKey = 'facebook_watch_resolve_v2_'.hash('sha256', $url);

        return $this->cache->get($cacheKey, function (ItemInterface $item) use ($url): ?string {
            $item->expiresAfter(600);

            try {
                $response = $this->httpClient->request('GET', $url, [
                    'max_redirects' => 0,
                    'timeout' => 8,
                    'headers' => [
                        'User-Agent' => 'Mozilla/5.0',
                        'Accept' => 'text/html',
                    ],
                ]);
                $location = $response->getHeaders(false)['location'][0] ?? '';
            } catch (\Throwable) {
                return null;
            }

            return $this->videoPermalink($location);
        });
    }

    private function videoPermalink(string $url): ?string
    {
        if (preg_match('#facebook\.com/[^/]+/videos/(\d+)#', $url, $match)) {
            return 'https://www.facebook.com/'.StationCatalog::FACEBOOK_PAGE_ID.'/videos/'.$match[1].'/';
        }

        if (preg_match('#[?&]v=(\d+)#', $url, $match)) {
            return 'https://www.facebook.com/watch/?v='.$match[1];
        }

        return null;
    }

    private function toBool(string $value): bool
    {
        return \in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
    }
}