<?php

declare(strict_types=1);

namespace App\MasterData\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\OpenApi\Model\Operation;
use App\MasterData\Api\State\SitePeopleProvider;

/** Who can be chosen for a site: site managers, and site foremen or foremen as the responsible one. */
#[ApiResource(
    shortName: 'OfficeSitePeople',
    operations: [
        new Get(
            uriTemplate: '/office/sites-people',
            security: "is_granted('sites.manage')",
            provider: SitePeopleProvider::class,
            openapi: new Operation(tags: ['Office Sites'], summary: 'People to choose as site manager and site foreman'),
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class SitePeople
{
    /**
     * @param list<SitePersonView> $siteManagers
     * @param list<SitePersonView> $siteForemen
     */
    public function __construct(
        #[ApiProperty(required: true)]
        public array $siteManagers,
        #[ApiProperty(required: true, description: 'Site foremen first, then foremen')]
        public array $siteForemen,
    ) {
    }
}
