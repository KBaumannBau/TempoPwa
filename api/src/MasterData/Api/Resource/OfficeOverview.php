<?php

declare(strict_types=1);

namespace App\MasterData\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use App\MasterData\Api\State\OverviewProvider;
use App\TimeTracking\Api\Resource\CrewMemberView;

/**
 * Overview of the site foreman and the site manager in the office (TempoVibe PcPolier /pc/polier, PcBl /pc/bl): the
 * own active sites and who clocked on them today. Hours and open days follow with the hours chain (tempo-pl6.12).
 */
#[ApiResource(
    shortName: 'OfficeOverview',
    operations: [
        new Get(
            uriTemplate: '/office/site-foreman/overview',
            security: "is_granted('office.site_foreman')",
            provider: OverviewProvider::class,
            openapi: new Operation(tags: ['Office Overview'], summary: 'Overview of the site foreman: his active sites (responsible site foreman today)'),
            name: OverviewProvider::SITE_FOREMAN,
        ),
        new Get(
            uriTemplate: '/office/site-manager/overview',
            security: "is_granted('office.site_manager')",
            provider: OverviewProvider::class,
            openapi: new Operation(tags: ['Office Overview'], summary: 'Overview of the site manager: his active sites (site manager today)'),
            name: OverviewProvider::SITE_MANAGER,
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class OfficeOverview
{
    /**
     * @param list<OverviewSiteView> $sites
     * @param list<CrewMemberView> $crew
     */
    public function __construct(
        #[ApiProperty(required: true, description: 'Day of the overview in German time (Y-m-d)', example: '2026-12-14')]
        public string $today,
        #[ApiProperty(required: true, description: 'Own active sites, by cost center descending')]
        public array $sites,
        #[ApiProperty(required: true, description: 'Who clocked today on the own sites, by last name')]
        public array $crew,
    ) {
    }
}
