<?php

declare(strict_types=1);

namespace App\Access\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class NewUserRequest
{
    #[Assert\NotBlank]
    #[Assert\Regex('/^[A-Za-z0-9._-]{1,64}$/')]
    #[ApiProperty(description: 'Personnel number, also the username', example: '1042')]
    public string $personnelNumber = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $firstName = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $lastName = '';

    #[Assert\Email]
    #[Assert\Length(max: 254)]
    #[ApiProperty(description: 'E-mail for the office sign-in (office roles)')]
    public ?string $email = null;

    #[Assert\NotBlank]
    #[ApiProperty(description: 'Company-wide role (tempo.role key)', example: 'skilled_worker')]
    public string $role = '';

    #[Assert\Choice(choices: ['wage_earner', 'salaried', 'apprentice'])]
    public string $employmentType = 'wage_earner';
}
