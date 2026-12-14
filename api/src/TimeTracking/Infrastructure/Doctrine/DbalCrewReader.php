<?php

declare(strict_types=1);

namespace App\TimeTracking\Infrastructure\Doctrine;

use App\TimeTracking\Application\CrewReader;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

final readonly class DbalCrewReader implements CrewReader
{
    public function __construct(private Connection $connection)
    {
    }

    public function onSites(array $siteIds, string $date): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT e.id, e.kind, e.client_time, e.site_id, e.smoking, d.person_id, p.first_name, p.last_name
               FROM tempo.valid_clock_event e
               JOIN tempo.work_day d ON d.id = e.work_day_id
               JOIN tempo.person p ON p.id = d.person_id
              WHERE d.work_date = :date
                AND d.id IN (SELECT x.work_day_id FROM tempo.clock_event x WHERE x.site_id IN (:sites))
              ORDER BY d.person_id, e.client_time, e.received_at',
            ['date' => $date, 'sites' => $siteIds],
            ['sites' => ArrayParameterType::STRING],
        );
        $people = [];
        foreach ($rows as $row) {
            $id = self::text($row['person_id']);
            $people[$id] ??= ['personId' => $id, 'firstName' => self::text($row['first_name']), 'lastName' => self::text($row['last_name']), 'rows' => []];
            $people[$id]['rows'][] = $row;
        }

        return array_values(array_map(static fn (array $p): array => [
            'personId' => $p['personId'], 'firstName' => $p['firstName'], 'lastName' => $p['lastName'], 'events' => DbalClockEventStore::events($p['rows']),
        ], $people));
    }

    private static function text(mixed $value): string
    {
        return \is_string($value) ? $value : '';
    }
}
