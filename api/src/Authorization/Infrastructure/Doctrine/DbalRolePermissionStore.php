<?php

declare(strict_types=1);

namespace App\Authorization\Infrastructure\Doctrine;

use App\Authorization\Application\RolePermissionStore;
use Doctrine\DBAL\Connection;

final readonly class DbalRolePermissionStore implements RolePermissionStore
{
    public function __construct(private Connection $connection, private DbalRoleRights $rights)
    {
    }

    public function roles(): array
    {
        $list = [];
        foreach ($this->connection->fetchAllAssociative('SELECT key, label FROM tempo.role ORDER BY own_staff DESC, per_site, key') as $row) {
            if (\is_string($row['key']) && \is_string($row['label'])) {
                $list[] = ['key' => $row['key'], 'label' => $row['label']];
            }
        }

        return $list;
    }

    public function all(): array
    {
        $matrix = [];
        foreach ($this->connection->fetchAllAssociative('SELECT role, permission, scope FROM tempo.role_permission') as $row) {
            if (\is_string($row['role']) && \is_string($row['permission']) && \is_string($row['scope'])) {
                $matrix[$row['role']][$row['permission']] = $row['scope'];
            }
        }

        return $matrix;
    }

    public function set(string $role, string $permission, string $scope): void
    {
        // Every permission has a row per role (migrations); the app may only UPDATE (RLS: admin)
        $changed = $this->connection->executeStatement(
            'UPDATE tempo.role_permission SET scope = :scope, changed_at = now() WHERE role = :role AND permission = :permission AND scope <> :scope',
            ['role' => $role, 'permission' => $permission, 'scope' => $scope],
        );
        if ($changed > 0) {
            $this->rights->reset();
        }
    }
}
