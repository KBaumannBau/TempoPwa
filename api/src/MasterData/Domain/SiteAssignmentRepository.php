<?php

declare(strict_types=1);

namespace App\MasterData\Domain;

interface SiteAssignmentRepository
{
    public function add(SiteAssignment $assignment): void;

    /** @return list<SiteAssignment> valid on the day */
    public function onSite(string $siteId, \DateTimeImmutable $day): array;

    /** @return list<SiteAssignment> valid on the day */
    public function ofPerson(string $personId, \DateTimeImmutable $day): array;
}
