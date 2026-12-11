<?php

declare(strict_types=1);

namespace App\Authorization\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

final readonly class RightsRole
{
    public function __construct(
        #[ApiProperty(required: true, example: 'site_foreman')]
        public string $key,
        #[ApiProperty(required: true, example: 'Polier')]
        public string $label,
        #[ApiProperty(required: true, description: 'Short label for the column', example: 'Polier')]
        public string $short,
    ) {
    }
}
