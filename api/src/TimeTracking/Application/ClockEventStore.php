<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

use App\TimeTracking\Domain\ClockEvent;

/** Work days and clock events (append only). */
interface ClockEventStore
{
    public function find(string $id): ?StoredClockEvent;

    /** Id of the work day of the person on the date, created if needed */
    public function workDay(string $personId, string $date): string;

    /** @return array{id: string, date: string}|null the latest work day of the person on or before the date */
    public function latestWorkDay(string $personId, string $onOrBefore): ?array;

    /** @return list<ClockEvent> valid events of the work day */
    public function validEvents(string $workDayId): array;

    /** Appends; false if the id exists already (another request was faster) */
    public function append(StoredClockEvent $event, ?string $deviceId, ?string $clientTimeIso): bool;

    public function siteIsActive(string $siteId): bool;
}
