<?php

declare(strict_types=1);

namespace App\MasterData\Application\Sites;

/** One site with its responsible people today (TempoVibe PcBaustellen, PcArchiv). */
final readonly class SiteSummary
{
    public function __construct(
        public string $id,
        public string $costCenter,
        public ?string $street,
        public ?string $postalCodeCity,
        public ?string $description,
        public bool $locationCheck,
        public bool $located,
        public ?SitePerson $siteManager,
        public ?SitePerson $siteForeman,
        public ?string $archivedAt,
        /** Planned wage hours of the site (Soll), null = none */
        public ?float $plannedHours = null,
    ) {
    }
}
