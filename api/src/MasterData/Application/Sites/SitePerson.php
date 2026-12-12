<?php

declare(strict_types=1);

namespace App\MasterData\Application\Sites;

/** A person who can be responsible for a site, with the company-wide role (site_manager, site_foreman or foreman). */
final readonly class SitePerson
{
    public function __construct(public string $personId, public string $firstName, public string $lastName, public string $role)
    {
    }
}
