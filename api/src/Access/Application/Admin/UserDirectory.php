<?php

declare(strict_types=1);

namespace App\Access\Application\Admin;

/** Persons with their company-wide role for the admin (tempo.person, tempo.person_role, tempo.account). */
interface UserDirectory
{
    /** @return list<UserSummary> own staff, sorted by last name */
    public function all(): array;

    public function find(string $personId): ?UserSummary;

    /** Role that may be given company-wide (own staff, not the subcontractor roles) */
    public function isAssignableRole(string $role): bool;

    public function personnelNumberTaken(string $personnelNumber): bool;

    public function emailTaken(string $email): bool;

    /** Creates the person with the role; the account is created by the caller. */
    public function createPerson(string $personId, NewUser $user, string $createdBy): void;

    /** Ends the current company-wide roles and gives the new one from today (nothing is deleted). */
    public function setRole(string $personId, string $role, string $grantedBy): void;
}
