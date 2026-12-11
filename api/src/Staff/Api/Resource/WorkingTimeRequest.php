<?php

declare(strict_types=1);

namespace App\Staff\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class WorkingTimeRequest
{
    #[Assert\NotBlank]
    #[Assert\Date]
    #[ApiProperty(description: 'Y-m-d, at the earliest the 1st of the next month', example: '2027-01-01')]
    public string $validFrom = '';

    #[Assert\Choice(choices: ['wage_earner', 'salaried', 'apprentice'])]
    public string $employmentType = 'wage_earner';

    #[Assert\Range(min: 1, max: 48)]
    #[ApiProperty(description: 'Weekly hours of the contract; null = by tariff (not for salaried)')]
    public ?float $weeklyHours = null;
}
