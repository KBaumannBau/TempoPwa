<?php

declare(strict_types=1);

namespace App\Authorization\Infrastructure\Doctrine;

use App\Authorization\Domain\SiteResponsibility;

/**
 * Until the sites exist (tempo-6di.3): nobody has own sites, so scope "own sites" allows nothing with a site as
 * target, and no foreman counts as site foreman. Replaced by a query on tempo.site and the roles per site.
 */
final class WithoutSites implements SiteResponsibility
{
    public function isResponsibleForemanOfActiveSite(string $personId): bool
    {
        return false;
    }

    public function isOwnSite(string $personId, string $siteId): bool
    {
        return false;
    }
}
