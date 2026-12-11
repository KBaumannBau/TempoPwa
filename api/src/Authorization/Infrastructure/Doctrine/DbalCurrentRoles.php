<?php

declare(strict_types=1);

namespace App\Authorization\Infrastructure\Doctrine;

use App\Authorization\Application\CurrentRoles;
use Doctrine\DBAL\Connection;

final readonly class DbalCurrentRoles implements CurrentRoles
{
    public function __construct(private Connection $connection)
    {
    }

    public function of(string $personId): array
    {
        /** @var list<string> $roles */
        $roles = $this->connection->fetchFirstColumn(
            'SELECT role FROM tempo.roles_of(:id) AS role ORDER BY role',
            ['id' => $personId],
        );

        return $roles;
    }
}
