<?php

declare(strict_types=1);

namespace App\Authorization\Application;

use App\Authorization\Domain\ActionPermissions;
use App\Authorization\Domain\Actor;
use App\Authorization\Domain\Permission;
use App\Authorization\Domain\RoleRights;
use App\Authorization\Domain\Scope;
use App\Authorization\Domain\SiteResponsibility;
use App\Authorization\Domain\Target;

/**
 * May the person do it (TempoVibe darf / darfAktion)? Without target: at all (menu, button). With target: exactly
 * there (own site, own person). The database checks again with RLS.
 */
final readonly class AccessDecider
{
    public function __construct(private RoleRights $rights, private SiteResponsibility $sites)
    {
    }

    /** Widest scope over all roles of the person, null = not allowed */
    public function scope(Actor $actor, Permission $permission): ?Scope
    {
        $scope = null;
        foreach ($actor->roles as $role) {
            $scope = $this->rights->scope($role, $permission)?->widest($scope) ?? $scope;
        }

        return $scope;
    }

    public function can(Actor $actor, Permission $permission, ?Target $target = null): bool
    {
        $scope = $this->scope($actor, $permission);

        return match (true) {
            $scope === null => false,
            $scope === Scope::All, $target === null => true,
            $scope === Scope::OwnSites => $target->siteId === null || $this->sites->isOwnSite($actor->personId, $target->siteId),
            default => $target->personId === null || $target->personId === $actor->personId,
        };
    }

    /**
     * May the person run the business operation? One of its permissions is enough; with sites, on all of them.
     *
     * @param list<string> $siteIds sites the call changes
     */
    public function canAct(Actor $actor, string $action, array $siteIds = []): bool
    {
        $permissions = ActionPermissions::for($action) ?? throw new \LogicException(\sprintf('Unknown action "%s" (ActionPermissions).', $action));
        foreach ($permissions as $permission) {
            if (array_all($siteIds, fn (string $siteId): bool => $this->can($actor, $permission, Target::site($siteId))) && $this->can($actor, $permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Permissions of the person with their scope, for menus and pages of the apps.
     *
     * @return array<string, string> permission => scope
     */
    public function permissions(Actor $actor): array
    {
        $result = [];
        foreach (Permission::cases() as $permission) {
            $scope = $this->scope($actor, $permission);
            if ($scope !== null) {
                $result[$permission->value] = $scope->value;
            }
        }

        return $result;
    }
}
