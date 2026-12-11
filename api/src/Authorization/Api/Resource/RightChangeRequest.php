<?php

declare(strict_types=1);

namespace App\Authorization\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class RightChangeRequest
{
    #[Assert\NotBlank]
    #[ApiProperty(example: 'site_manager')]
    public string $role = '';

    #[Assert\NotBlank]
    #[ApiProperty(example: 'costs.view')]
    public string $permission = '';

    #[Assert\Choice(choices: ['all', 'own_sites', 'self', 'none'])]
    #[ApiProperty(example: 'own_sites')]
    public string $scope = 'none';
}
