<?php

declare(strict_types=1);

namespace App\Authorization\Domain;

/**
 * Rights per role in force (tempo.role_permission, editable in the office). Start values: DefaultRights.
 */
interface RoleRights
{
    /** Scope of the role for the permission, null = not allowed */
    public function scope(string $role, Permission $permission): ?Scope;
}
