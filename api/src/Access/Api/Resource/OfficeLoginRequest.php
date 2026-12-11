<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class OfficeLoginRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 64)]
    #[ApiProperty(description: 'Login name, the same as on the phone (personnel number); e-mail follows (ADR 0005)', example: '1001')]
    public string $username = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    #[ApiProperty(description: 'Own password, the same as on the phone')]
    public string $password = '';
}
