<?php

namespace App\Entity;

use App\Repository\AirHostRepository;
use App\Station\Host;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AirHostRepository::class)]
#[ORM\Table(name: 'air_host')]
class AirHost
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private string $name = '';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    private string $role = '';

    #[ORM\Column(length: 120)]
    #[Assert\Length(max: 120)]
    private string $showName = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 600)]
    private string $bio = '';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    private string $initials = '';

    #[ORM\Column(length: 7)]
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: '/^#[0-9A-Fa-f]{6}$/', message: 'Use a color like #1a237e.')]
    private string $accent = '#1a237e';

    #[ORM\Column(nullable: true)]
    #[Assert\NotNull(message: 'Add the number that shows on the card.')]
    #[Assert\Range(min: 0, max: 99)]
    private ?int $cardNumber = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $imagePath = null;

    #[ORM\Column]
    private int $position = 0;

    /**
     * @var Collection<int, ProgramSlot>
     */
    #[ORM\ManyToMany(targetEntity: ProgramSlot::class, mappedBy: 'hosts')]
    private Collection $slots;

    public function __construct()
    {
        $this->slots = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = trim($name);
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $this->role = trim($role);
    }

    public function getShowName(): string
    {
        return $this->showName;
    }

    public function setShowName(string $showName): void
    {
        $this->showName = trim($showName);
    }

    public function getBio(): string
    {
        return $this->bio;
    }

    public function setBio(string $bio): void
    {
        $this->bio = trim($bio);
    }

    public function getInitials(): string
    {
        return $this->initials;
    }

    public function setInitials(string $initials): void
    {
        $this->initials = trim($initials);
    }

    public function getAccent(): string
    {
        return $this->accent;
    }

    public function setAccent(string $accent): void
    {
        $this->accent = strtolower(trim($accent));
    }

    public function getCardNumber(): ?int
    {
        return $this->cardNumber;
    }

    public function setCardNumber(?int $cardNumber): void
    {
        $this->cardNumber = $cardNumber;
    }

    public function getImagePath(): ?string
    {
        return $this->imagePath;
    }

    public function setImagePath(?string $imagePath): void
    {
        $this->imagePath = $imagePath;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    /**
     * @return Collection<int, ProgramSlot>
     */
    public function getSlots(): Collection
    {
        return $this->slots;
    }

    public function addSlot(ProgramSlot $slot): void
    {
        if (!$this->slots->contains($slot)) {
            $this->slots->add($slot);
        }
    }

    public function removeSlot(ProgramSlot $slot): void
    {
        $this->slots->removeElement($slot);
    }

    public function toHost(?string $show = null): Host
    {
        return new Host($this->name, $this->role, $show ?? $this->showName, $this->bio, $this->initials, $this->accent, $this->cardNumber, $this->imagePath, $this->id);
    }

    public static function fromHost(Host $host, int $position): self
    {
        $entity = new self();
        $entity->setName($host->name);
        $entity->setRole($host->role);
        $entity->setShowName($host->show);
        $entity->setBio($host->bio);
        $entity->setInitials($host->initials);
        $entity->setAccent($host->accent);
        $entity->setCardNumber($host->number);
        $entity->setPosition($position);

        return $entity;
    }
}
