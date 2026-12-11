<?php

declare(strict_types=1);

namespace App\Staff\Application;

use App\Staff\Domain\ChildBirthMonth;

/** Changes that apply at once (contact, exit, notes for the time rules, vacation, children). */
final readonly class EmployeeChanges
{
    /**
     * @param list<ChildBirthMonth> $children the complete list
     */
    public function __construct(
        public ?string $contactPhone,
        public ?string $email,
        public ?\DateTimeImmutable $exitDate,
        public bool $under18,
        public bool $singleParent,
        public bool $usesApp,
        public int $vacationDaysPerYear,
        public array $children,
    ) {
    }
}
