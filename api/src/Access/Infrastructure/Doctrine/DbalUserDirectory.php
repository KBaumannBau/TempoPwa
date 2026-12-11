<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Doctrine;

use App\Access\Application\Admin\NewUser;
use App\Access\Application\Admin\UserDirectory;
use App\Access\Application\Admin\UserSummary;
use Doctrine\DBAL\Connection;

final readonly class DbalUserDirectory implements UserDirectory
{
    /** Company-wide roles valid today */
    private const CURRENT = 'r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date)';

    public function __construct(private Connection $connection)
    {
    }

    public function all(): array
    {
        return $this->select('', []);
    }

    public function find(string $personId): ?UserSummary
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $personId)) {
            return null;
        }

        return $this->select('AND p.id = :id', ['id' => $personId])[0] ?? null;
    }

    public function isAssignableRole(string $role): bool
    {
        return (bool) $this->connection->fetchOne('SELECT EXISTS (SELECT 1 FROM tempo.role WHERE key = :role AND own_staff)', ['role' => $role]);
    }

    public function personnelNumberTaken(string $personnelNumber): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT EXISTS (SELECT 1 FROM tempo.person WHERE personnel_number = :n) OR EXISTS (SELECT 1 FROM tempo.account WHERE username = :n)',
            ['n' => $personnelNumber],
        );
    }

    public function emailTaken(string $email): bool
    {
        return (bool) $this->connection->fetchOne('SELECT EXISTS (SELECT 1 FROM tempo.account WHERE lower(email) = lower(:email))', ['email' => $email]);
    }

    public function createPerson(string $personId, NewUser $user, string $createdBy): void
    {
        $this->connection->insert('tempo.person', [
            'id' => $personId, 'personnel_number' => $user->personnelNumber, 'first_name' => $user->firstName,
            'last_name' => $user->lastName, 'employment_type' => $user->employmentType, 'created_by' => $createdBy,
        ]);
        $this->connection->insert('tempo.person_role', ['person_id' => $personId, 'role' => $user->role, 'granted_by' => $createdBy]);
    }

    public function setRole(string $personId, string $role, string $grantedBy): void
    {
        // "Today" as the database sees it, the same day as in tempo.roles_of()
        $params = ['person' => $personId, 'role' => $role, 'by' => $grantedBy];
        $this->connection->transactional(function () use ($params): void {
            // End the current roles yesterday (a role given today and changed again today was never in force)
            $this->connection->executeStatement(
                'UPDATE tempo.person_role r SET valid_to = current_date - 1 WHERE r.person_id = :person AND NOT (r.role = :role AND r.valid_from = current_date) AND '.self::CURRENT,
                $params,
            );
            $this->connection->executeStatement(
                'INSERT INTO tempo.person_role (person_id, role, valid_from, granted_by) VALUES (:person, :role, current_date, :by)
                 ON CONFLICT (person_id, role, valid_from) DO UPDATE SET valid_to = NULL, granted_by = :by, granted_at = now()',
                $params,
            );
        });
    }

    /**
     * @param array<string, string> $params
     *
     * @return list<UserSummary>
     */
    private function select(string $where, array $params): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT p.id, p.personnel_number, p.first_name, p.last_name, a.email, a.status,
                    (SELECT r.role FROM tempo.person_role r WHERE r.person_id = p.id AND '.self::CURRENT.' ORDER BY r.granted_at DESC LIMIT 1) AS role,
                    EXISTS (SELECT 1 FROM tempo.second_factor f WHERE f.person_id = p.id AND f.confirmed_at IS NOT NULL AND f.removed_at IS NULL) AS second_factor,
                    (SELECT coalesce(json_agg(json_build_object(\'role\', s.role, \'site\', site.cost_center || coalesce(\' \' || site.description, \'\')) ORDER BY site.cost_center), \'[]\')
                       FROM tempo.person_site_role s JOIN tempo.site site ON site.id = s.site_id
                      WHERE s.person_id = p.id AND site.archived_at IS NULL AND s.valid_from <= current_date AND (s.valid_to IS NULL OR s.valid_to >= current_date)) AS site_roles
               FROM tempo.person p
               LEFT JOIN tempo.account a ON a.person_id = p.id
              WHERE NOT EXISTS (SELECT 1 FROM tempo.person_role r JOIN tempo.role k ON k.key = r.role WHERE r.person_id = p.id AND NOT k.own_staff AND '.self::CURRENT.')
                '.$where.'
              ORDER BY p.last_name, p.first_name',
            $params,
        );

        return array_map(static function (array $row): UserSummary {
            $siteRoles = json_decode(\is_string($row['site_roles']) ? $row['site_roles'] : '[]', true);
            $list = [];
            foreach (\is_array($siteRoles) ? $siteRoles : [] as $item) {
                if (\is_array($item) && \is_string($item['role'] ?? null) && \is_string($item['site'] ?? null)) {
                    $list[] = ['role' => $item['role'], 'site' => $item['site']];
                }
            }

            return new UserSummary(
                self::text($row['id']) ?? '',
                self::text($row['personnel_number']),
                self::text($row['first_name']) ?? '',
                self::text($row['last_name']) ?? '',
                self::text($row['email']),
                self::text($row['role']),
                self::text($row['status']),
                (bool) $row['second_factor'],
                $list,
            );
        }, $rows);
    }

    private static function text(mixed $value): ?string
    {
        return \is_string($value) ? $value : null;
    }
}
