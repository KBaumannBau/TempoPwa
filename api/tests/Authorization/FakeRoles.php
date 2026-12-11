<?php

declare(strict_types=1);

namespace App\Tests\Authorization;

use App\Authorization\Application\CurrentRoles;

/** Roles per person for tests */
final class FakeRoles implements CurrentRoles
{
    /** @param array<string, list<string>> $roles */
    public function __construct(private readonly array $roles)
    {
    }

    public function of(string $personId): array
    {
        return $this->roles[$personId] ?? [];
    }
}
