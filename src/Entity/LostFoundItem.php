<?php

namespace App\Entity;

use App\Repository\LostFoundRepository;
use App\Station\LostFoundCatalog;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: LostFoundRepository::class)]
#[ORM\Table(name: 'lost_found_item')]
class LostFoundItem
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_PICKUP = 'pickup';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_ARCHIVED = 'archived';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 16)]
    #[Assert\Choice(choices: ['lost', 'found'])]
    private string $kind = 'lost';

    #[ORM\Column(length: 32)]
    #[Assert\Choice(choices: ['phone', 'wallet', 'keys', 'bag', 'id', 'clothing', 'electronics', 'other'])]
    private string $category = 'other';

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank(message: 'Enter a title. English or Bisaya is fine.')]
    #[Assert\Length(max: 180)]
    private string $title = '';

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Length(max: 180)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    #[ORM\Column(length: 180)]
    #[Assert\Length(max: 180)]
    private string $area = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagePath = null;

    #[ORM\Column(length: 16)]
    #[Assert\Choice(choices: [self::STATUS_ACTIVE, self::STATUS_PICKUP, self::STATUS_RESOLVED, self::STATUS_ARCHIVED])]
    private string $status = self::STATUS_ACTIVE;

    #[ORM\Column]
    private \DateTimeImmutable $reportedAt;

    public function __construct()
    {
        $this->reportedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function setKind(string $kind): void
    {
        $this->kind = $kind;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): void
    {
        $this->category = $category;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(?string $title): void
    {
        $this->title = trim($title ?? '');
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $name = trim($name ?? '');
        $this->name = '' === $name ? null : $name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(?string $description): void
    {
        $this->description = trim($description ?? '');
    }

    public function getArea(): string
    {
        return $this->area;
    }

    public function setArea(?string $area): void
    {
        $this->area = trim($area ?? '');
    }

    public function getImagePath(): ?string
    {
        return $this->imagePath;
    }

    public function setImagePath(?string $imagePath): void
    {
        $this->imagePath = $imagePath;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getReportedAt(): \DateTimeImmutable
    {
        return $this->reportedAt;
    }

    public function setReportedAt(\DateTimeImmutable $reportedAt): void
    {
        $this->reportedAt = $reportedAt;
    }

    public function isOnPublicBoard(): bool
    {
        return \in_array($this->status, [self::STATUS_ACTIVE, self::STATUS_PICKUP], true);
    }

    public function showsPickupStatus(): bool
    {
        return self::STATUS_PICKUP === $this->status || 'found' === $this->kind;
    }

    public function adminTitle(): string
    {
        return '' !== $this->title ? $this->title : '(untitled)';
    }

    /**
     * @return array{en: string, local: string}
     */
    public function kindLabels(): array
    {
        return LostFoundCatalog::KINDS[$this->kind];
    }

    /**
     * @return array{en: string, local: string}
     */
    public function categoryLabels(): array
    {
        return LostFoundCatalog::CATEGORIES[$this->category];
    }

    /**
     * Short status line for the public board.
     *
     * @return array{en: string, local: string}
     */
    public function publicStatusLabels(): array
    {
        if ($this->showsPickupStatus()) {
            return ['en' => 'AT THE STATION', 'local' => 'NAA SA ESTASYON'];
        }

        return ['en' => 'Still missing', 'local' => 'Nawala pa'];
    }

    public function adminKindLabel(): string
    {
        return 'found' === $this->kind ? 'TURNED IN AT THE STATION' : 'LOST';
    }

    public function adminStatusLabel(): string
    {
        if (self::STATUS_ARCHIVED === $this->status) {
            return 'Archived';
        }

        if (self::STATUS_RESOLVED === $this->status) {
            return 'Resolved';
        }

        if ($this->showsPickupStatus()) {
            return 'TURNED IN AT THE STATION';
        }

        return 'LOST';
    }
}