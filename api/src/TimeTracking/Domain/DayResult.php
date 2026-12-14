<?php

declare(strict_types=1);

namespace App\TimeTracking\Domain;

/** Result of a work day (TempoVibe TagRechnung). Minutes are rounded to whole minutes. */
final readonly class DayResult
{
    /**
     * @param list<array{from: \DateTimeImmutable, to: ?\DateTimeImmutable, minutes: int, smoking: bool}> $pauses
     * @param array<string, int> $minutesPerSite working minutes per site id ('' = without site)
     */
    public function __construct(
        public DayState $state,
        public ?\DateTimeImmutable $start,
        public ?\DateTimeImmutable $end,
        public int $workMinutes,
        public int $pauseMinutes,
        public array $pauses,
        /** Pause blocks of at least 15 minutes (§ 4 ArbZG) */
        public int $legalPauseMinutes,
        /** Pause deducted automatically at the end because the legal pause was missing (contained in pauseMinutes) */
        public int $autoPauseMinutes,
        public array $minutesPerSite,
        /** Not finished and the start is longer ago than a shift can last: the end was forgotten, nothing counts on */
        public bool $endMissing,
        /** Planned end of a running smoking break */
        public ?\DateTimeImmutable $smokingEndsAt,
        /** Site of the last event with a site */
        public ?string $siteId,
    ) {
    }
}
