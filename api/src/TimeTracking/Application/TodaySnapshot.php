<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

use App\TimeTracking\Domain\DayResult;

/** The own current work day with its calculation and the days where the end is missing. */
final readonly class TodaySnapshot
{
    /**
     * @param list<StoredClockEvent> $events
     * @param list<string> $endMissingDates
     */
    public function __construct(
        public string $today,
        public \DateTimeImmutable $serverTime,
        public string $firstName,
        /** wage_earner, salaried, apprentice: salaried people are not located */
        public string $employmentType,
        /** Date of the current work day (yesterday for a shift over midnight) */
        public string $workDate,
        public string $status,
        public array $events,
        public DayResult $result,
        public ?string $lastSiteId,
        public array $endMissingDates,
    ) {
    }
}
