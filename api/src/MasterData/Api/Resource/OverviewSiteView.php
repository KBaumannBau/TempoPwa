<?php

declare(strict_types=1);

namespace App\MasterData\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use App\MasterData\Application\Sites\SiteSummary;

/** One site in the overview (TempoVibe BaustellenTabelle): who is responsible and the planned hours. */
final readonly class OverviewSiteView
{
    public function __construct(
        #[ApiProperty(required: true)]
        public string $id,
        #[ApiProperty(required: true, example: '2417')]
        public string $costCenter,
        #[ApiProperty(required: true)]
        public ?string $street,
        #[ApiProperty(required: true, example: '84028 Landshut')]
        public ?string $postalCodeCity,
        #[ApiProperty(required: true, description: 'Baumaßnahme')]
        public ?string $description,
        #[ApiProperty(required: true)]
        public ?SitePersonView $siteManager,
        #[ApiProperty(required: true, description: 'Responsible site foreman, can be a foreman')]
        public ?SitePersonView $siteForeman,
        #[ApiProperty(required: true, description: 'Planned wage hours (Soll), null = no target')]
        public ?float $plannedHours,
    ) {
    }

    public static function of(SiteSummary $s): self
    {
        return new self($s->id, $s->costCenter, $s->street, $s->postalCodeCity, $s->description, SitePersonView::of($s->siteManager), SitePersonView::of($s->siteForeman), $s->plannedHours);
    }
}
