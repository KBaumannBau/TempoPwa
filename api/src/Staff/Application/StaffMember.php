<?php

declare(strict_types=1);

namespace App\Staff\Application;

/** One employee with master data, working time, vacation, children and app access (TempoVibe PcMitarbeiter). */
final readonly class StaffMember
{
    /**
     * @param array{validFrom: string, employmentType: string, targetMonThu: float, targetFri: float, weeklyHours: ?float}|null $workingTime current
     * @param list<array{validFrom: string, employmentType: string, targetMonThu: float, targetFri: float, weeklyHours: ?float}> $plannedWorkingTimes changes to come
     * @param list<string> $children "MM/YYYY"
     */
    public function __construct(
        public string $personId,
        public ?string $personnelNumber,
        public string $firstName,
        public string $lastName,
        public ?string $role,
        public string $employmentType,
        public ?string $entryDate,
        public ?string $exitDate,
        public bool $under18,
        public bool $singleParent,
        public bool $usesApp,
        public bool $sickNoteDayOne,
        public ?string $contactPhone,
        public ?string $email,
        public ?string $accessStatus,
        public ?string $letterIssuedAt,
        public ?string $letterValidUntil,
        public ?array $workingTime,
        public array $plannedWorkingTimes,
        public ?float $vacationDaysPerYear,
        public array $children,
    ) {
    }
}
