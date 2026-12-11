<?php

declare(strict_types=1);

namespace App\Tests\Authorization;

use App\Authorization\Domain\SiteResponsibility;

/** Sites per person for tests: person => list of own site ids; responsible foremen */
final class FakeSites implements SiteResponsibility
{
    /**
     * @param array<string, list<string>> $ownSites
     * @param list<string>                $responsibleForemen
     */
    public function __construct(private readonly array $ownSites = [], private readonly array $responsibleForemen = [])
    {
    }

    public function isResponsibleForemanOfActiveSite(string $personId): bool
    {
        return \in_array($personId, $this->responsibleForemen, true);
    }

    public function isOwnSite(string $personId, string $siteId): bool
    {
        return \in_array($siteId, $this->ownSites[$personId] ?? [], true);
    }
}
