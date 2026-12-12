<?php

declare(strict_types=1);

namespace App\MasterData\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class NewSiteRequest
{
    #[Assert\Regex(pattern: '/^\d{3,5}$/', message: 'cost_center_invalid')]
    #[ApiProperty(description: 'Only digits, 3 to 5', example: '2417')]
    public string $costCenter = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    #[ApiProperty(description: 'Street and house number')]
    public string $street = '';

    #[Assert\Regex(pattern: '/^\d{5}$/')]
    public string $postalCode = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 80)]
    public string $city = '';

    #[Assert\Length(max: 200)]
    #[ApiProperty(description: 'Baumaßnahme (optional)')]
    public ?string $description = null;

    public bool $locationCheck = true;

    #[Assert\NotBlank]
    #[Assert\Uuid]
    public string $siteManagerId = '';

    #[Assert\Uuid]
    #[ApiProperty(description: 'Site foreman or foreman (optional)')]
    public ?string $siteForemanId = null;
}
