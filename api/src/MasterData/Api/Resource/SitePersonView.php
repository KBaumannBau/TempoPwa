<?php

declare(strict_types=1);

namespace App\MasterData\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use App\MasterData\Application\Sites\SitePerson;

final readonly class SitePersonView
{
    public function __construct(
        #[ApiProperty(required: true)]
        public string $personId,
        #[ApiProperty(required: true)]
        public string $firstName,
        #[ApiProperty(required: true)]
        public string $lastName,
        #[ApiProperty(required: true, description: 'Company-wide role today', example: 'site_foreman')]
        public string $role,
    ) {
    }

    public static function of(?SitePerson $person): ?self
    {
        return $person === null ? null : new self($person->personId, $person->firstName, $person->lastName, $person->role);
    }
}
