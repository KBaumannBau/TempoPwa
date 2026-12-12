<?php

declare(strict_types=1);

namespace App\MasterData\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\MasterData\Api\State\ArchiveSiteProcessor;
use App\MasterData\Api\State\AssignSiteProcessor;
use App\MasterData\Api\State\CreateSiteProcessor;
use App\MasterData\Api\State\RestoreSiteProcessor;
use App\MasterData\Api\State\SiteProvider;
use App\MasterData\Application\Sites\SiteSummary;

/**
 * Sites in the office (TempoVibe /pc/baustellen with the tab archive): right sites.manage. A new site can be chosen
 * in the app at once; an archived one cannot.
 */
#[ApiResource(
    shortName: 'OfficeSite',
    operations: [
        new GetCollection(
            uriTemplate: '/office/sites',
            paginationEnabled: false,
            security: "is_granted('sites.manage')",
            provider: SiteProvider::class,
            openapi: new Operation(tags: ['Office Sites'], summary: 'Active sites, by cost center descending'),
        ),
        new GetCollection(
            uriTemplate: '/office/sites/archive',
            paginationEnabled: false,
            security: "is_granted('sites.manage')",
            provider: SiteProvider::class,
            openapi: new Operation(tags: ['Office Sites'], summary: 'Archived sites, last archived first'),
            name: 'office_sites_archive',
        ),
        new Get(
            uriTemplate: '/office/sites/{id}',
            security: "is_granted('sites.manage')",
            provider: SiteProvider::class,
            openapi: new Operation(tags: ['Office Sites'], summary: 'One site', responses: [404 => new Response('site_not_found')]),
        ),
        new Post(
            uriTemplate: '/office/sites',
            input: NewSiteRequest::class,
            security: "is_granted('action:createSite')",
            processor: CreateSiteProcessor::class,
            openapi: new Operation(
                tags: ['Office Sites'],
                summary: 'Create a site with its site manager (required) and site foreman (optional) from today',
                description: '409 `cost_center_taken`, `cost_center_archived`; 422 `site_manager_invalid`, `site_foreman_invalid`.',
                responses: [409 => new Response('Cost center taken or in the archive'), 422 => new Response('Invalid input')],
            ),
        ),
        new Post(
            uriTemplate: '/office/sites/{id}/site-manager',
            status: 200,
            input: SiteAssignmentRequest::class,
            read: false,
            security: "is_granted('action:changeSite')",
            processor: AssignSiteProcessor::class,
            openapi: new Operation(tags: ['Office Sites'], summary: 'New site manager from today (required, not null)', responses: [404 => new Response('site_not_found'), 422 => new Response('site_manager_required or site_manager_invalid')]),
        ),
        new Post(
            uriTemplate: '/office/sites/{id}/site-foreman',
            status: 200,
            input: SiteAssignmentRequest::class,
            read: false,
            security: "is_granted('action:changeSite')",
            processor: AssignSiteProcessor::class,
            openapi: new Operation(tags: ['Office Sites'], summary: 'New site foreman (or foreman) from today; null removes him', responses: [404 => new Response('site_not_found'), 422 => new Response('site_foreman_invalid')]),
        ),
        new Post(
            uriTemplate: '/office/sites/{id}/archive',
            status: 200,
            input: false,
            read: false,
            security: "is_granted('action:archiveSite')",
            processor: ArchiveSiteProcessor::class,
            openapi: new Operation(tags: ['Office Sites'], summary: 'Archive: not offered in the app any more; hours stay', responses: [404 => new Response('site_not_found')]),
        ),
        new Post(
            uriTemplate: '/office/sites/{id}/restore',
            status: 200,
            input: false,
            read: false,
            security: "is_granted('action:archiveSite')",
            processor: RestoreSiteProcessor::class,
            openapi: new Operation(tags: ['Office Sites'], summary: 'Back to the active sites (undo, warranty work)', responses: [404 => new Response('site_not_found')]),
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class OfficeSite
{
    public function __construct(
        #[ApiProperty(identifier: true, required: true)]
        public string $id,
        #[ApiProperty(required: true, example: '2417')]
        public string $costCenter,
        #[ApiProperty(required: true)]
        public ?string $street,
        #[ApiProperty(required: true, example: '84028 Landshut')]
        public ?string $postalCodeCity,
        #[ApiProperty(required: true, description: 'Baumaßnahme')]
        public ?string $description,
        #[ApiProperty(required: true, description: 'false = no fixed place (e.g. small jobs), no location check')]
        public bool $locationCheck,
        #[ApiProperty(required: true, description: 'Position of the site known (needed for the location check)')]
        public bool $located,
        #[ApiProperty(required: true)]
        public ?SitePersonView $siteManager,
        #[ApiProperty(required: true, description: 'Responsible site foreman, can be a foreman')]
        public ?SitePersonView $siteForeman,
        #[ApiProperty(required: true)]
        public ?\DateTimeImmutable $archivedAt,
    ) {
    }

    public static function of(SiteSummary $s): self
    {
        return new self(
            $s->id, $s->costCenter, $s->street, $s->postalCodeCity, $s->description, $s->locationCheck, $s->located,
            SitePersonView::of($s->siteManager), SitePersonView::of($s->siteForeman),
            $s->archivedAt !== null ? new \DateTimeImmutable($s->archivedAt) : null,
        );
    }
}
