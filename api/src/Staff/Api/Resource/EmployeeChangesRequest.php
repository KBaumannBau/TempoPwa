<?php

declare(strict_types=1);

namespace App\Staff\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use Symfony\Component\Validator\Constraints as Assert;

/** Everything that applies at once; the complete state is sent (as in the form of the office). */
final class EmployeeChangesRequest
{
    #[Assert\Length(max: 40)]
    public ?string $contactPhone = null;

    #[Assert\Email]
    #[Assert\Length(max: 254)]
    public ?string $email = null;

    #[Assert\Date]
    #[ApiProperty(description: 'Y-m-d or null')]
    public ?string $exitDate = null;

    public bool $under18 = false;

    public bool $singleParent = false;

    public bool $usesApp = true;

    #[Assert\Range(min: 20, max: 40)]
    #[ApiProperty(description: 'Working days per year (20–40)', example: 30)]
    public int $vacationDaysPerYear = 30;

    /** @var list<string> */
    #[Assert\All([new Assert\Regex(pattern: '/^(0[1-9]|1[0-2])\/20\d\d$/')])]
    #[ApiProperty(description: 'Children: month and year of birth, MM/YYYY', example: ['03/2019'])]
    public array $children = [];
}
