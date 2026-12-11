<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class SecondFactorRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 20)]
    #[ApiProperty(description: '6-digit code of the authenticator app, or a recovery code (XXXXX-XXXXX)', example: '123456')]
    public string $code = '';
}
