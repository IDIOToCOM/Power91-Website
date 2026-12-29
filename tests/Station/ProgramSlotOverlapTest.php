<?php

namespace App\Tests\Station;

use App\Entity\ProgramSlot;
use PHPUnit\Framework\TestCase;

final class ProgramSlotOverlapTest extends TestCase
{
    public function testSameDayAndTimeOverlaps(): void
    {
        $morning = $this->slot('Morning Power', 6, 10, [1]);
        $clash = $this->slot('Late Morning', 6, 10, [1]);

        self::assertTrue($morning->overlaps($clash));
    }

    public function testPartialOverlapOnTheSameDayIsBlocked(): void
    {
        $morning = $this->slot('Morning Power', 6, 10, [1]);
        $clash = $this->slot('Brunch Mix', 8, 12, [1]);

        self::assertTrue($morning->overlaps($clash));
    }

    public function testShowsThatOnlyTouchAtTheHourAreAllowed(): void
    {
        $morning = $this->slot('Morning Power', 6, 10, [1]);
        $midday = $this->slot('Midday Variety', 10, 14, [1]);

        self::assertFalse($morning->overlaps($midday));
    }

    public function testSameHoursOnDifferentDaysDoNotOverlap(): void
    {
        $monday = $this->slot('Morning Power', 6, 10, [1]);
        $tuesday = $this->slot('Tuesday Morning', 6, 10, [2]);

        self::assertFalse($monday->overlaps($tuesday));
    }

    public function testOvernightShowOverlapsTheEarlyMorningOnTheSameDay(): void
    {
        $overnight = $this->slot('Night Watch', 22, 2, [1]);
        $early = $this->slot('Dawn Mix', 1, 3, [1]);

        self::assertTrue($overnight->overlaps($early));
    }

    public function testOvernightShowDoesNotSpillOntoTheNextDayUnlessThatDayIsSelected(): void
    {
        $overnight = $this->slot('Night Watch', 22, 2, [1]);
        $tuesdayDawn = $this->slot('Dawn Mix', 1, 3, [2]);

        self::assertFalse($overnight->overlaps($tuesdayDawn));
    }

    /**
     * @param list<int> $weekdays
     */
    private function slot(string $title, int $startHour, int $endHour, array $weekdays): ProgramSlot
    {
        $slot = new ProgramSlot();
        $slot->setTitle($title);
        $slot->setHostName('Power 91 Automation');
        $slot->setGenre('Test');
        $slot->setStartHour($startHour);
        $slot->setEndHour($endHour);
        $slot->setWeekdays($weekdays);

        return $slot;
    }
}
