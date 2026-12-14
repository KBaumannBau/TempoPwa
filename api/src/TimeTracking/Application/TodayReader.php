<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

/** What the phone needs to show and calculate the own day (read model, docs/pwa/offline.md). */
interface TodayReader
{
    /** @return array{firstName: string, employmentType: string}|null */
    public function person(string $personId): ?array;

    /** @return list<array{id: string, date: string, status: string}> work days of the person from the date on, oldest first */
    public function workDaysFrom(string $personId, string $from): array;

    /** @return list<StoredClockEvent> valid events of the work day by time */
    public function validStored(string $workDayId): array;

    /** Site of the last clock event of the person with a site */
    public function lastSiteId(string $personId): ?string;
}
