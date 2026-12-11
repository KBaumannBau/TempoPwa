<?php

declare(strict_types=1);

namespace App\Authorization\Infrastructure\Doctrine;

use App\Authorization\Domain\SiteResponsibility;
use Doctrine\DBAL\Connection;

/**
 * Own sites from tempo.person_site_role (valid today): as site manager or as responsible site foreman.
 * A person responsible as site foreman for a site that is not archived acts as site foreman (TempoVibe appRolle).
 */
final readonly class DbalSiteResponsibility implements SiteResponsibility
{
    public function __construct(private Connection $connection)
    {
    }

    public function isResponsibleForemanOfActiveSite(string $personId): bool
    {
        return (bool) $this->connection->fetchOne(
            "SELECT EXISTS (SELECT 1 FROM tempo.person_site_role r JOIN tempo.site s ON s.id = r.site_id
              WHERE r.person_id = :person AND r.role = 'site_foreman' AND s.archived_at IS NULL
                AND r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date))",
            ['person' => $personId],
        );
    }

    public function isOwnSite(string $personId, string $siteId): bool
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $siteId)) {
            return false;
        }

        return (bool) $this->connection->fetchOne(
            "SELECT EXISTS (SELECT 1 FROM tempo.person_site_role r
              WHERE r.person_id = :person AND r.site_id = :site AND r.role IN ('site_manager', 'site_foreman')
                AND r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date))",
            ['person' => $personId, 'site' => $siteId],
        );
    }
}
