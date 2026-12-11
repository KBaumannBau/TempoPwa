<?php

declare(strict_types=1);

namespace App\MasterData\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\QueryParameter;
use ApiPlatform\OpenApi\Model\Operation;
use App\MasterData\Api\State\PublicHolidayProvider;

/** Public holidays in Bavaria for calendars, target hours and requests (same list in both apps). */
#[ApiResource(
    shortName: 'PublicHoliday',
    operations: [
        new GetCollection(
            uriTemplate: '/mobile/public-holidays',
            paginationEnabled: false,
            security: "is_granted('IS_AUTHENTICATED')",
            provider: PublicHolidayProvider::class,
            parameters: ['year' => new QueryParameter(schema: ['type' => 'integer', 'minimum' => 1900, 'maximum' => 2200], description: 'Year, default: current year')],
            openapi: new Operation(tags: ['Master data'], summary: 'Public holidays of a year (Bavaria)'),
        ),
        new GetCollection(
            uriTemplate: '/office/public-holidays',
            paginationEnabled: false,
            security: "is_granted('IS_AUTHENTICATED')",
            provider: PublicHolidayProvider::class,
            parameters: ['year' => new QueryParameter(schema: ['type' => 'integer', 'minimum' => 1900, 'maximum' => 2200], description: 'Year, default: current year')],
            openapi: new Operation(tags: ['Master data'], summary: 'Public holidays of a year (Bavaria)'),
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class PublicHolidayView
{
    public function __construct(
        #[ApiProperty(identifier: true, required: true, description: 'Day (Y-m-d)', example: '2026-12-25')]
        public string $date,
        #[ApiProperty(required: true, description: 'German name, translated by the app with tx()', example: '1. Weihnachtstag')]
        public string $name,
    ) {
    }
}
