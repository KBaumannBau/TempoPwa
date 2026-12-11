<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

final readonly class OfficeUserSiteRole
{
    public function __construct(
        #[ApiProperty(required: true, description: 'site_manager, site_foreman or foreman', example: 'site_foreman')]
        public string $role,
        #[ApiProperty(required: true, description: 'Cost center and description of the site')]
        public string $site,
    ) {
    }
}
