<?php

declare(strict_types=1);

namespace App\Authorization\Infrastructure\Doctrine;

use App\Authorization\Domain\Permission;
use App\Authorization\Domain\RoleRights;
use App\Authorization\Domain\Scope;
use Doctrine\DBAL\Connection;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Rights per role from tempo.role_permission, read once per request (a few hundred rows).
 * A permission in the code without a row in the table counts as not allowed.
 */
final class DbalRoleRights implements RoleRights, ResetInterface
{
    /** @var array<string, array<string, Scope>>|null role => permission => scope */
    private ?array $rights = null;

    public function __construct(private readonly Connection $connection)
    {
    }

    public function scope(string $role, Permission $permission): ?Scope
    {
        return $this->load()[$role][$permission->value] ?? null;
    }

    public function reset(): void
    {
        $this->rights = null;
    }

    /** @return array<string, array<string, Scope>> */
    private function load(): array
    {
        if ($this->rights === null) {
            $this->rights = [];
            $rows = $this->connection->fetchAllAssociative("SELECT role, permission, scope FROM tempo.role_permission WHERE scope <> 'none'");
            foreach ($rows as $row) {
                $scope = Scope::tryFrom(\is_string($row['scope']) ? $row['scope'] : '');
                if ($scope !== null && \is_string($row['role']) && \is_string($row['permission'])) {
                    $this->rights[$row['role']][$row['permission']] = $scope;
                }
            }
        }

        return $this->rights;
    }
}
