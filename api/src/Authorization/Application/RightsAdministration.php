<?php

declare(strict_types=1);

namespace App\Authorization\Application;

use App\Access\Application\Admin\AdminRejected;
use App\Authorization\Domain\Permission;
use App\Authorization\Domain\Scope;

/**
 * Rights matrix role × permission (docs/rights.md, ● all · ◐ own sites · ○ self · – not allowed), changed by the admin.
 * Rights per role only, never per person. A change applies from the next request and is in the audit log.
 */
final readonly class RightsAdministration
{
    /** Without these the admin role could not open the office or this page any more */
    private const ADMIN_NEEDS = [Permission::OfficeUse, Permission::OfficeAdmin];

    public function __construct(private RolePermissionStore $store)
    {
    }

    public function change(string $role, string $permission, string $scope): void
    {
        $known = Permission::tryFrom($permission);
        if ($known === null || !\in_array($role, array_column($this->store->roles(), 'key'), true) || ($scope !== 'none' && Scope::tryFrom($scope) === null)) {
            throw AdminRejected::unknownRole();
        }
        if ($role === 'admin' && $scope === 'none' && \in_array($known, self::ADMIN_NEEDS, true)) {
            throw AdminRejected::adminLockout();
        }
        $this->store->set($role, $permission, $scope);
    }
}
