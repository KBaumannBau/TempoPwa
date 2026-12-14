<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

use App\TimeTracking\Domain\DayResult;

/** A person who clocked today on one of the sites (crew of today, TempoVibe PcPolier „Kolonne heute“). */
final readonly class CrewMember
{
    public function __construct(
        public string $personId,
        public string $firstName,
        public string $lastName,
        public DayResult $result,
        /** Site of the last event, one of the own sites */
        public string $siteId,
        public \DateTimeImmutable $lastEventAt,
    ) {
    }
}
