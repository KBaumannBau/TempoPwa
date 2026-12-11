<?php

declare(strict_types=1);

namespace App\Access\Application\Admin;

/** One user in "Benutzer und Rollen" (TempoVibe PcAdmin): person, company-wide role, access and second factor. */
final readonly class UserSummary
{
    /**
     * @param list<array{role: string, site: string}> $siteRoles roles per site (from the site list, read only here)
     */
    public function __construct(
        public string $personId,
        public ?string $personnelNumber,
        public string $firstName,
        public string $lastName,
        public ?string $email,
        public ?string $role,
        public ?string $accessStatus,
        public bool $secondFactor,
        public array $siteRoles,
    ) {
    }
}
