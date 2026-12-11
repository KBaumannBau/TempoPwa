<?php

declare(strict_types=1);

namespace App\Authorization\Domain;

/**
 * Which sites belong to a person (for scope "own sites"): as site manager or as responsible (site) foreman.
 * Implemented with the master data (tempo-6di.3); until then nobody has own sites.
 */
interface SiteResponsibility
{
    public function isResponsibleForemanOfActiveSite(string $personId): bool;

    /** Is the person site manager (site manager role) or responsible site foreman (site foreman role) of the site? */
    public function isOwnSite(string $personId, string $siteId): bool;
}
