<?php

declare(strict_types=1);

namespace App\Authorization\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Authorization\Api\Resource\RightsMatrix;
use App\Authorization\Api\Resource\RightsPermission;
use App\Authorization\Api\Resource\RightsRole;
use App\Authorization\Application\RolePermissionStore;
use App\Authorization\Domain\DefaultRights;
use App\Authorization\Domain\Permission;

/**
 * Columns in the order of docs/rights.md, rows in the order of the permissions in the code.
 *
 * @implements ProviderInterface<RightsMatrix>
 */
final readonly class RightsMatrixProvider implements ProviderInterface
{
    public function __construct(private RolePermissionStore $store)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): RightsMatrix
    {
        $labels = array_column($this->store->roles(), 'label', 'key');
        $matrix = $this->store->all();
        $roles = [];
        foreach (DefaultRights::ROLES as $key => $short) {
            $roles[] = new RightsRole($key, $labels[$key] ?? $short, $short);
        }
        $permissions = [];
        foreach (Permission::cases() as $permission) {
            $scopes = [];
            foreach (array_keys(DefaultRights::ROLES) as $role) {
                $scopes[$role] = $matrix[$role][$permission->value] ?? 'none';
            }
            $permissions[] = new RightsPermission($permission->value, $permission->label(), $scopes);
        }

        return new RightsMatrix($roles, $permissions);
    }
}
