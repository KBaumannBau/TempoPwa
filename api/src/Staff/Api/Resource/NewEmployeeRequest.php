<?php

declare(strict_types=1);

namespace App\Staff\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

final class NewEmployeeRequest
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $firstName = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $lastName = '';

    #[Assert\Choice(choices: ['wage_earner', 'salaried', 'apprentice'])]
    public string $employmentType = 'wage_earner';

    #[Assert\NotBlank]
    #[ApiProperty(description: 'Company-wide role (tempo.role key, not admin or management)', example: 'skilled_worker')]
    public string $role = 'skilled_worker';

    #[Assert\NotBlank]
    #[Assert\Date]
    #[ApiProperty(description: 'Y-m-d', example: '2027-01-04')]
    public string $entryDate = '';

    #[Assert\Email]
    #[Assert\Length(max: 254)]
    #[ApiProperty(description: 'Optional; for office roles also the office sign-in')]
    public ?string $email = null;

    #[Assert\Length(max: 40)]
    public ?string $contactPhone = null;
}
