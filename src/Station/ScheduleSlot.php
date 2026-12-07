<?php

namespace App\Station;

final readonly class ScheduleSlot
{
    /**
     * @param list<int> $weekdays ISO-8601 weekdays (1 = Monday, 7 = Sunday)
     */
    public function __construct(
        public string $title,
        public string $host,
        public string $genre,
        public int $startHour,
        public int $endHour,
        public array $weekdays,
        public ?string $accent = null,
    ) {
    }

    public function withAccent(?string $accent): self
    {
        return new self($this->title, $this->host, $this->genre, $this->startHour, $this->endHour, $this->weekdays, $accent);
    }

    public function airsOn(int $weekday): bool
    {
        return \in_array($weekday, $this->weekdays, true);
    }

    public function isLiveAt(\DateTimeImmutable $time): bool
    {
        if (!$this->airsOn((int) $time->format('N'))) {
            return false;
        }

        $hour = (int) $time->format('G');

        if ($this->endHour > $this->startHour) {
            return $hour >= $this->startHour && $hour < $this->endHour;
        }

        return $hour >= $this->startHour || $hour < $this->endHour;
    }

    public function windowLabel(): string
    {
        return sprintf('%s – %s', self::formatHour($this->startHour), self::formatHour($this->endHour));
    }

    public function endsAt(\DateTimeImmutable $time): \DateTimeImmutable
    {
        if (24 === $this->endHour) {
            return $time->setTime(0, 0, 0)->modify('+1 day');
        }

        $end = $time->setTime($this->endHour, 0, 0);

        return $end <= $time ? $end->modify('+1 day') : $end;
    }

    public static function formatHour(int $hour): string
    {
        $normalized = $hour % 24;
        $period = $normalized >= 12 ? 'PM' : 'AM';
        $twelve = $normalized % 12;

        if (0 === $twelve) {
            $twelve = 12;
        }

        return sprintf('%d %s', $twelve, $period);
    }
}
