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
            'SELECT role FROM tempo.person_role
              WHERE person_id = :id AND valid_from <= current_date AND (valid_to IS NULL OR valid_to >= current_date)
              ORDER BY role',
            ['id' => $personId],
        );

        return $roles;
    }
}
