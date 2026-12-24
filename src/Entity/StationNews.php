<?php

namespace App\Entity;

use App\Repository\StationNewsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: StationNewsRepository::class)]
#[ORM\Table(name: 'station_news')]
class StationNews
{
  public const HOMEPAGE_HIDE_NONE = 0;
  public const HOMEPAGE_HIDE_WEEK = 7;
  public const HOMEPAGE_HIDE_MONTH = 30;

  #[ORM\Id]
  #[ORM\GeneratedValue]
  #[ORM\Column]
  private ?int $id = null;

  #[ORM\Column(length: 180)]
  #[Assert\NotBlank]
  #[Assert\Length(max: 180)]
  private string $title = '';

  #[ORM\Column(length: 200, unique: true)]
  #[Assert\NotBlank(message: 'Enter a URL slug. The site will not create one for you.')]
  #[Assert\Length(max: 200)]
  #[Assert\Regex(pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', message: 'Use lowercase letters, numbers, and dashes only.')]
  private string $slug = '';

  #[ORM\Column(length: 320)]
  #[Assert\Length(max: 320)]
  private string $teaser = '';

  #[ORM\Column(type: Types::TEXT)]
  #[Assert\NotBlank]
  private string $body = '';

  #[ORM\Column(length: 255, nullable: true)]
  private ?string $imagePath = null;

  /**
   * @var list<string>
   */
  #[ORM\Column(type: Types::JSON)]
  private array $tags = [];

  #[ORM\Column]
  private bool $isPublished = false;

  #[ORM\Column]
  private bool $isFeatured = false;

  #[ORM\Column(nullable: true)]
  private ?\DateTimeImmutable $pinnedAt = null;

  #[ORM\Column]
  private int $homepageHideDays = self::HOMEPAGE_HIDE_NONE;

  #[ORM\Column]
  private \DateTimeImmutable $publishedAt;

  public function __construct()
  {
    $this->publishedAt = new \DateTimeImmutable();
  }

  public function getId(): ?int
  {
    return $this->id;
  }

  public function getTitle(): string
  {
    return $this->title;
  }

  public function setTitle(string $title): void
  {
    $this->title = trim($title);
  }

  public function getSlug(): string
  {
    return $this->slug;
  }

  public function setSlug(string $slug): void
  {
    $this->slug = strtolower(trim($slug));
  }

  public function getTeaser(): string
  {
    $excerpt = $this->excerptFromBody();

    return '' !== $excerpt ? $excerpt : $this->teaser;
  }

  public function setTeaser(string $teaser): void
  {
    $this->teaser = trim($teaser);
  }

  public function getBody(): string
  {
    return $this->body;
  }

  public function setBody(string $body): void
  {
    $this->body = trim($body);
    $excerpt = $this->excerptFromBody();
    if ('' !== $excerpt) {
      $this->teaser = $excerpt;
    }
  }

  private function excerptFromBody(int $limit = 280): string
  {
    $text = trim((string) preg_replace('/\s+/u', ' ', $this->body));
    if ('' === $text) {
      return '';
    }

    if (mb_strlen($text) <= $limit) {
      return $text;
    }

    $cut = mb_substr($text, 0, $limit);
    $space = mb_strrpos($cut, ' ');
    if (false !== $space && $space > 160) {
      $cut = mb_substr($cut, 0, $space);
    }

    return rtrim($cut, " \t.,;:").'…';
  }

  public function getImagePath(): ?string
  {
    return $this->imagePath;
  }

  public function setImagePath(?string $imagePath): void
  {
    $this->imagePath = $imagePath;
  }

  /**
   * @return list<string>
   */
  public function getTags(): array
  {
    return $this->tags;
  }

  /**
   * @param list<string> $tags
   */
  public function setTags(array $tags): void
  {
    $clean = [];
    foreach ($tags as $tag) {
      $tag = trim((string) $tag);
      if ('' !== $tag) {
        $clean[] = $tag;
      }
    }
    $this->tags = array_values(array_unique($clean));
  }

  public function isPublished(): bool
  {
    return $this->isPublished;
  }

  public function setPublished(bool $isPublished): void
  {
    $this->isPublished = $isPublished;
  }

  public function isFeatured(): bool
  {
    return $this->isFeatured;
  }

  public function setFeatured(bool $isFeatured): void
  {
    if ($isFeatured && !$this->isFeatured) {
      $this->pinnedAt = new \DateTimeImmutable();
    } elseif (!$isFeatured) {
      $this->pinnedAt = null;
    }

    $this->isFeatured = $isFeatured;
  }

  public function getPinnedAt(): ?\DateTimeImmutable
  {
    return $this->pinnedAt;
  }

  public function getHomepageHideDays(): int
  {
    return $this->homepageHideDays;
  }

  public function setHomepageHideDays(int $homepageHideDays): void
  {
    $this->homepageHideDays = $homepageHideDays;
  }

  public function getPublishedAt(): \DateTimeImmutable
  {
    return $this->publishedAt;
  }

  public function setPublishedAt(\DateTimeImmutable $publishedAt): void
  {
    $this->publishedAt = $publishedAt;
  }

  public function isPublic(\DateTimeImmutable $now): bool
  {
    return $this->isPublished;
  }

  public function visibleOnHomepage(\DateTimeImmutable $now): bool
  {
    if (!$this->isPublic($now)) {
      return false;
    }

    if (self::HOMEPAGE_HIDE_NONE === $this->homepageHideDays) {
      return true;
    }

    return $this->publishedAt->modify(sprintf('+%d days', $this->homepageHideDays)) > $now;
  }

  public function homepageHideLabel(): string
  {
    return match ($this->homepageHideDays) {
      self::HOMEPAGE_HIDE_WEEK => '7 days',
      self::HOMEPAGE_HIDE_MONTH => '30 days',
      default => 'No limit',
    };
  }
}