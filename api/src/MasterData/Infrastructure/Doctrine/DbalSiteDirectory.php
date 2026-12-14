<?php

declare(strict_types=1);

namespace App\MasterData\Infrastructure\Doctrine;

use App\MasterData\Application\Sites\SiteDirectory;
use App\MasterData\Application\Sites\SitePerson;
use App\MasterData\Application\Sites\SiteSummary;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

final readonly class DbalSiteDirectory implements SiteDirectory
{
    private const RESPONSIBLE = "(SELECT json_build_object('personId', p.id, 'firstName', p.first_name, 'lastName', p.last_name, 'role', coalesce(
            (SELECT r.role FROM tempo.person_role r WHERE r.person_id = p.id AND r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date) ORDER BY r.granted_at DESC LIMIT 1), ''))
          FROM tempo.person_site_role a JOIN tempo.person p ON p.id = a.person_id
         WHERE a.site_id = s.id AND a.role = '%s' AND a.valid_from <= current_date AND (a.valid_to IS NULL OR a.valid_to >= current_date)
         ORDER BY a.valid_from DESC LIMIT 1)";

    public function __construct(private Connection $connection)
    {
    }

    public function all(bool $archived): array
    {
        return $archived
            ? $this->select('s.archived_at IS NOT NULL', [], 's.archived_at DESC, s.cost_center')
            : $this->select('s.archived_at IS NULL', [], 's.cost_center DESC');
    }

    public function find(string $siteId): ?SiteSummary
    {
        if (!Uuid::isValid($siteId)) {
            return null;
        }

        return $this->select('s.id = :id', ['id' => $siteId], 's.cost_center')[0] ?? null;
    }

    public function responsibleFor(string $personId, string $siteRole): array
    {
        if (!Uuid::isValid($personId)) {
            return [];
        }

        return $this->select(
            's.archived_at IS NULL AND EXISTS (SELECT 1 FROM tempo.person_site_role a WHERE a.site_id = s.id AND a.person_id = :person AND a.role = :role
                AND a.valid_from <= current_date AND (a.valid_to IS NULL OR a.valid_to >= current_date))',
            ['person' => $personId, 'role' => $siteRole],
            's.cost_center DESC',
        );
    }

    public function withRole(string ...$roles): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT DISTINCT ON (p.last_name, p.first_name, p.id) p.id, p.first_name, p.last_name, r.role
               FROM tempo.person p JOIN tempo.person_role r ON r.person_id = p.id
              WHERE r.role IN (:roles) AND r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date)
                AND (p.exit_date IS NULL OR p.exit_date >= current_date)
              ORDER BY p.last_name, p.first_name, p.id, r.granted_at DESC',
            ['roles' => array_values($roles)],
            ['roles' => ArrayParameterType::STRING],
        );

        return array_map(static fn (array $row): SitePerson => new SitePerson(self::text($row['id']), self::text($row['first_name']), self::text($row['last_name']), self::text($row['role'])), $rows);
    }

    /**
     * @param array<string, string> $params
     *
     * @return list<SiteSummary>
     */
    private function select(string $where, array $params, string $order): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT s.id, s.cost_center, s.street, s.postal_code_city, s.description, s.location_check,
                    s.latitude IS NOT NULL AS located, s.archived_at, s.planned_hours,
                    '.\sprintf(self::RESPONSIBLE, 'site_manager').' AS site_manager,
                    '.\sprintf(self::RESPONSIBLE, 'site_foreman').' AS site_foreman
               FROM tempo.site s WHERE '.$where.' ORDER BY '.$order,
            $params,
        );

        return array_map(static fn (array $row): SiteSummary => new SiteSummary(
            self::text($row['id']),
            self::text($row['cost_center']),
            self::optional($row['street']),
            self::optional($row['postal_code_city']),
            self::optional($row['description']),
            (bool) $row['location_check'],
            (bool) $row['located'],
            self::person($row['site_manager']),
            self::person($row['site_foreman']),
            self::optional($row['archived_at']),
            is_numeric($row['planned_hours']) ? (float) $row['planned_hours'] : null,
        ), $rows);
    }

    private static function person(mixed $json): ?SitePerson
    {
        $value = \is_string($json) ? json_decode($json, true) : null;
        if (!\is_array($value) || !\is_string($value['personId'] ?? null)) {
            return null;
        }

        return new SitePerson($value['personId'], self::text($value['firstName'] ?? ''), self::text($value['lastName'] ?? ''), self::text($value['role'] ?? ''));
    }

    private static function text(mixed $value): string
    {
        return \is_string($value) ? $value : '';
    }

    private static function optional(mixed $value): ?string
    {
        return \is_string($value) ? $value : null;
    }
}
