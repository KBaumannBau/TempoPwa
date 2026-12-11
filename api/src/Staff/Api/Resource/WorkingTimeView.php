<?php

declare(strict_types=1);

namespace App\Staff\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;

final readonly class WorkingTimeView
{
    public function __construct(
        #[ApiProperty(required: true, description: 'Y-m-d')]
        public string $validFrom,
        #[ApiProperty(required: true, openapiContext: ['enum' => ['wage_earner', 'salaried', 'apprentice']])]
        public string $employmentType,
        #[ApiProperty(required: true, example: 8.5)]
        public float $targetMonThu,
        #[ApiProperty(required: true, example: 7)]
        public float $targetFri,
        #[ApiProperty(required: true, description: 'null = by tariff')]
        public ?float $weeklyHours,
    ) {
    }
}
