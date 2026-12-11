<?php

declare(strict_types=1);

namespace App\Staff\Application;

use App\Staff\Domain\ChildBirthMonth;
use App\Staff\Domain\WorkingTime;

/** Employees in the database (tempo.person and the tables with valid from); RLS checks staff.manage for writing. */
interface StaffDirectory
{
    /** @return list<StaffMember> own staff without management and admin, sorted by last name */
    public function all(): array;

    public function find(string $personId): ?StaffMember;

    /** Next free personnel number (4 digits, the highest one plus 1); call inside the transaction of create() */
    public function nextPersonnelNumber(): string;

    public function emailTaken(string $email, ?string $exceptPersonId = null): bool;

    public function isAssignableRole(string $role): bool;

    /** Person with role, working time and vacation from the entry date (the account is created by the caller) */
    public function create(string $personId, string $personnelNumber, NewEmployee $employee, WorkingTime $workingTime, int $vacationDays, string $by): void;

    public function change(string $personId, EmployeeChanges $changes, string $by): void;

    /** Working time and group from a date (one row per date: a second change on the same date replaces it) */
    public function setWorkingTime(string $personId, \DateTimeImmutable $validFrom, WorkingTime $workingTime, string $by): void;

    public function setSickNoteDayOne(string $personId, bool $required): void;

    /** @param \Closure(): void $work */
    public function transactional(\Closure $work): void;
}
