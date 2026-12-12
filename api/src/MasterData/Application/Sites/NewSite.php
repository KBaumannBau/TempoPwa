<?php

declare(strict_types=1);

namespace App\MasterData\Application\Sites;

final readonly class NewSite
{
    public function __construct(
        public string $costCenter,
        public string $street,
        public string $postalCode,
        public string $city,
        public ?string $description,
        public bool $locationCheck,
        public string $siteManagerId,
        public ?string $siteForemanId,
    ) {
    }
}
