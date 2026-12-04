<?php

namespace App\Entity;

use App\Repository\LostFoundRepository;
use App\Station\LostFoundCatalog;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: LostFoundRepository::class)]
#[ORM\Table(name: 'lost_found_item')]
class LostFoundItem
{
    public const STATUS_ACTIVE = 'active';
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
    #[Assert\Length(max: 180)]
    private string $titleEn = '';

    #[ORM\Column(length: 180)]
    #[Assert\Length(max: 180)]
    private string $titleLocal = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $descriptionEn = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $descriptionLocal = '';

    #[ORM\Column(length: 180)]
    #[Assert\Length(max: 180)]
    private string $areaEn = '';

    #[ORM\Column(length: 180)]
    #[Assert\Length(max: 180)]
    private string $areaLocal = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagePath = null;

    #[ORM\Column(length: 16)]
    #[Assert\Choice(choices: [self::STATUS_ACTIVE, self::STATUS_RESOLVED, self::STATUS_ARCHIVED])]
    private string $status = self::STATUS_ACTIVE;

    #[ORM\Column]
    private bool $published = true;

    #[ORM\Column(type: Types::TEXT)]
    private string $internalNotes = '';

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

    public function reference(): string
    {
        return sprintf('LF-%04d', $this->id ?? 0);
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

    public function getTitleEn(): string
    {
        return $this->titleEn;
    }

    public function setTitleEn(?string $titleEn): void
    {
        $this->titleEn = trim($titleEn ?? '');
    }

    public function getTitleLocal(): string
    {
        return $this->titleLocal;
    }

    public function setTitleLocal(?string $titleLocal): void
    {
        $this->titleLocal = trim($titleLocal ?? '');
    }

    public function getDescriptionEn(): string
    {
        return $this->descriptionEn;
    }

    public function setDescriptionEn(?string $descriptionEn): void
    {
        $this->descriptionEn = trim($descriptionEn ?? '');
    }

    public function getDescriptionLocal(): string
    {
        return $this->descriptionLocal;
    }

    public function setDescriptionLocal(?string $descriptionLocal): void
    {
        $this->descriptionLocal = trim($descriptionLocal ?? '');
    }

    public function getAreaEn(): string
    {
        return $this->areaEn;
    }

    public function setAreaEn(?string $areaEn): void
    {
        $this->areaEn = trim($areaEn ?? '');
    }

    public function getAreaLocal(): string
    {
        return $this->areaLocal;
    }

    public function setAreaLocal(?string $areaLocal): void
    {
        $this->areaLocal = trim($areaLocal ?? '');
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

    public function isPublished(): bool
    {
        return $this->published;
    }

    public function setPublished(bool $published): void
    {
        $this->published = $published;
    }

    public function getInternalNotes(): string
    {
        return $this->internalNotes;
    }

    public function setInternalNotes(?string $internalNotes): void
    {
        $this->internalNotes = trim($internalNotes ?? '');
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
        return $this->published && self::STATUS_ACTIVE === $this->status;
    }

    public function adminTitle(): string
    {
        if ('' !== $this->titleEn) {
            return $this->titleEn;
        }

        return '' !== $this->titleLocal ? $this->titleLocal : '(untitled)';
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

    #[Assert\Callback]
    public function validateCopy(ExecutionContextInterface $context): void
    {
        if ('' === $this->titleEn && '' === $this->titleLocal) {
            $context->buildViolation('Enter a title in English, Bisaya, or both.')
                ->atPath('titleEn')
                ->addViolation();
        }
    }
}
