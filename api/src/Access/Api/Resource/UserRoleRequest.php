<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class UserRoleRequest
{
    #[Assert\NotBlank]
    #[ApiProperty(description: 'Company-wide role (tempo.role key)', example: 'site_foreman')]
    public string $role = '';
}
