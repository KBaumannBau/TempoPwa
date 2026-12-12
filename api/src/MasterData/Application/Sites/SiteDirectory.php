<?php

declare(strict_types=1);

namespace App\MasterData\Application\Sites;

/** Reading sites and the people that can be responsible for them. */
interface SiteDirectory
{
    /** @return list<SiteSummary> active (or archived) sites, active by cost center descending, archived by archive date descending */
    public function all(bool $archived): array;

    public function find(string $siteId): ?SiteSummary;

    /** @return list<SitePerson> people with the company-wide role today (e.g. site_manager; site_foreman and foreman) */
    public function withRole(string ...$roles): array;
}
