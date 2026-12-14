<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

use App\TimeTracking\Domain\ClockEvent;

/** Clock events of a day on given sites (row level security shows only what the reader may see). */
interface CrewReader
{
    /**
     * @param list<string> $siteIds
     *
     * @return list<array{personId: string, firstName: string, lastName: string, events: list<ClockEvent>}> people with an event on the sites that day
     */
    public function onSites(array $siteIds, string $date): array;
}
