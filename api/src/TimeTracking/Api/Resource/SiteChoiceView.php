<?php

declare(strict_types=1);

namespace App\TimeTracking\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

/** An active site to clock on (TempoVibe /ma/baustelle). */
final readonly class SiteChoiceView
{
    public function __construct(
        #[ApiProperty(required: true)]
        public string $id,
        #[ApiProperty(required: true, example: '25050')]
        public string $costCenter,
        #[ApiProperty(required: true)]
        public ?string $street,
        #[ApiProperty(required: true, example: '84028 Landshut')]
        public ?string $postalCodeCity,
        #[ApiProperty(required: true, description: 'Name of the responsible site foreman')]
        public ?string $siteForeman,
    ) {
    }
}
