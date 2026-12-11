<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class OfficeLoginRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 254)]
    #[ApiProperty(description: 'E-mail address of the account (ADR 0005); the personnel number also works, e.g. for the first sign-in with the letter', example: 'anna.weber@k-baumann.example')]
    public string $login = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 200)]
    #[ApiProperty(description: 'Own password, the same as on the phone')]
    public string $password = '';
}
