<?php

declare(strict_types=1);

namespace App\Staff\Application;

use App\Staff\Domain\EmploymentType;

final readonly class NewEmployee
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public EmploymentType $employmentType,
        public string $role,
        public \DateTimeImmutable $entryDate,
        public ?string $email,
        public ?string $contactPhone,
    ) {
    }
}
