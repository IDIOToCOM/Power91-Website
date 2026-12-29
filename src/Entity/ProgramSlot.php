<?php

namespace App\Entity;

use App\Repository\ProgramSlotRepository;
use App\Station\ScheduleSlot;
use App\Validator\NoScheduleOverlap;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: ProgramSlotRepository::class)]
#[ORM\Table(name: 'program_slot')]
#[NoScheduleOverlap]
class ProgramSlot
{
    /**
     * @var array<string, int>
     */
    public const WEEKDAYS = [
        'Monday' => 1,
        'Tuesday' => 2,
        'Wednesday' => 3,
        'Thursday' => 4,
        'Friday' => 5,
        'Saturday' => 6,
        'Sunday' => 7,
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private string $title = '';

    #[ORM\Column(length: 120)]
    #[Assert\Length(max: 120)]
    private string $hostName = '';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    private string $genre = '';

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 23)]
    private int $startHour = 6;

    #[ORM\Column]
    #[Assert\Range(min: 0, max: 24)]
    private int $endHour = 10;

    /**
     * @var list<int>
     */
    #[ORM\Column(type: Types::JSON)]
    #[Assert\Count(min: 1, minMessage: 'Pick at least one day.')]
    #[Assert\All([new Assert\Choice(choices: [1, 2, 3, 4, 5, 6, 7])])]
    private array $weekdays = [1];

    #[ORM\Column]
    private int $position = 0;

    /**
     * @var Collection<int, AirHost>
     */
    #[ORM\ManyToMany(targetEntity: AirHost::class, inversedBy: 'slots')]
    #[ORM\JoinTable(name: 'program_slot_host')]
    #[ORM\JoinColumn(name: 'program_slot_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'air_host_id', referencedColumnName: 'id', onDelete: 'RESTRICT')]
    private Collection $hosts;

    public function __construct()
    {
        $this->hosts = new ArrayCollection();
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

    public function getHostName(): string
    {
        return $this->hostName;
    }

    public function setHostName(?string $hostName): void
    {
        $this->hostName = trim((string) $hostName);
    }

    /**
     * @return Collection<int, AirHost>
     */
    public function getHosts(): Collection
    {
        return $this->hosts;
    }

    public function addHost(AirHost $host): void
    {
        if (!$this->hosts->contains($host)) {
            $this->hosts->add($host);
            $host->addSlot($this);
        }
    }

    public function removeHost(AirHost $host): void
    {
        if ($this->hosts->removeElement($host)) {
            $host->removeSlot($this);
        }
    }

    public function hasHost(AirHost $host): bool
    {
        return $this->hosts->contains($host);
    }

    public function syncHostNameFromTeam(): void
    {
        if ($this->hosts->isEmpty()) {
            return;
        }

        $hosts = $this->hosts->toArray();
        usort($hosts, static function (AirHost $left, AirHost $right): int {
            return $left->getPosition() <=> $right->getPosition()
                ?: ($left->getId() ?? 0) <=> ($right->getId() ?? 0);
        });

        $this->hostName = implode(' & ', array_map(
            static fn (AirHost $host): string => $host->getName(),
            $hosts,
        ));
    }

    public function getGenre(): string
    {
        return $this->genre;
    }

    public function setGenre(string $genre): void
    {
        $this->genre = trim($genre);
    }

    public function getStartHour(): int
    {
        return $this->startHour;
    }

    public function setStartHour(int $startHour): void
    {
        $this->startHour = $startHour;
    }

    public function getEndHour(): int
    {
        return $this->endHour;
    }

    public function setEndHour(int $endHour): void
    {
        $this->endHour = $endHour;
    }

    /**
     * @return list<int>
     */
    public function getWeekdays(): array
    {
        return $this->weekdays;
    }

    /**
     * @param list<int|string> $weekdays
     */
    public function setWeekdays(array $weekdays): void
    {
        $days = array_map(static fn (int|string $day): int => (int) $day, $weekdays);
        sort($days);
        $this->weekdays = array_values(array_unique($days));
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): void
    {
        $this->position = $position;
    }

    public function weekdayLabel(): string
    {
        return self::weekdayNames($this->weekdays);
    }

    public function windowLabel(): string
    {
        return sprintf('%s – %s', ScheduleSlot::formatHour($this->startHour), ScheduleSlot::formatHour($this->endHour));
    }

    public function overlaps(self $other): bool
    {
        if ([] === array_intersect($this->weekdays, $other->weekdays)) {
            return false;
        }

        foreach ($this->hourRanges() as [$start, $end]) {
            foreach ($other->hourRanges() as [$otherStart, $otherEnd]) {
                if ($start < $otherEnd && $otherStart < $end) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return list<int>
     */
    public function sharedWeekdays(self $other): array
    {
        return array_values(array_intersect($this->weekdays, $other->weekdays));
    }

    /**
     * @param list<int> $weekdays
     */
    public static function weekdayNames(array $weekdays): string
    {
        $names = array_flip(self::WEEKDAYS);
        $labels = [];
        foreach ($weekdays as $day) {
            if (isset($names[$day])) {
                $labels[] = $names[$day];
            }
        }

        return implode(', ', $labels);
    }

    public function toScheduleSlot(): ScheduleSlot
    {
        return new ScheduleSlot($this->title, $this->hostName, $this->genre, $this->startHour, $this->endHour, $this->weekdays);
    }

    public static function fromScheduleSlot(ScheduleSlot $slot, int $position): self
    {
        $entity = new self();
        $entity->setTitle($slot->title);
        $entity->setHostName($slot->host);
        $entity->setGenre($slot->genre);
        $entity->setStartHour($slot->startHour);
        $entity->setEndHour($slot->endHour);
        $entity->setWeekdays($slot->weekdays);
        $entity->setPosition($position);

        return $entity;
    }

    #[Assert\Callback]
    public function validateHours(ExecutionContextInterface $context): void
    {
        if ($this->startHour === $this->endHour) {
            $context->buildViolation('The end time has to be different from the start.')->atPath('endHour')->addViolation();
        }
    }

    #[Assert\Callback]
    public function validateHosts(ExecutionContextInterface $context): void
    {
        if ($this->hosts->isEmpty() && '' === $this->hostName) {
            $context->buildViolation('Choose a DJ from the team, or type a host name for a show with no DJ.')->atPath('hosts')->addViolation();
        }
    }

    /**
     * @return list<array{0: int, 1: int}>
     */
    private function hourRanges(): array
    {
        if ($this->endHour > $this->startHour) {
            return [[$this->startHour, $this->endHour]];
        }

        $ranges = [[$this->startHour, 24]];
        if ($this->endHour > 0) {
            $ranges[] = [0, $this->endHour];
        }

        return $ranges;
    }
}
