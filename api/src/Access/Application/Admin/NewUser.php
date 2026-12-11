<?php

declare(strict_types=1);

namespace App\Access\Application\Admin;

/** A new user from the office: person with role and an invited account (the letter follows separately). */
final readonly class NewUser
{
    public function __construct(
        public string $personnelNumber,
        public string $firstName,
        public string $lastName,
        public ?string $email,
        public string $role,
        public string $employmentType,
    ) {
    }
}
