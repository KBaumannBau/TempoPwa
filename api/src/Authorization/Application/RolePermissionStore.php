<?php

declare(strict_types=1);

namespace App\Authorization\Application;

/** The rights table tempo.role_permission as the admin sees and changes it (RLS: only the admin changes). */
interface RolePermissionStore
{
    /** @return list<array{key: string, label: string}> roles in the order of the table */
    public function roles(): array;

    /** @return array<string, array<string, string>> role => permission => scope (all, own_sites, self or none) */
    public function all(): array;

    public function set(string $role, string $permission, string $scope): void;
}
