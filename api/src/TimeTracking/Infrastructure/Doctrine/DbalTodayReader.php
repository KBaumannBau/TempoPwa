<?php

declare(strict_types=1);

namespace App\TimeTracking\Infrastructure\Doctrine;

use App\TimeTracking\Application\ClockEventStore;
use App\TimeTracking\Application\StoredClockEvent;
use App\TimeTracking\Application\TodayReader;
use Doctrine\DBAL\Connection;

final readonly class DbalTodayReader implements TodayReader
{
    public function __construct(private Connection $connection, private ClockEventStore $store)
    {
    }

    public function person(string $personId): ?array
    {
        $row = $this->connection->fetchAssociative(
            "SELECT p.first_name, coalesce((SELECT w.employment_type FROM tempo.person_working_time w WHERE w.person_id = p.id AND w.valid_from <= current_date
                    AND w.employment_type IS NOT NULL ORDER BY w.valid_from DESC LIMIT 1), p.employment_type) AS employment_type
               FROM tempo.person p WHERE p.id = :id",
            ['id' => $personId],
        );

        return $row === false ? null : ['firstName' => \is_string($row['first_name']) ? $row['first_name'] : '', 'employmentType' => \is_string($row['employment_type']) ? $row['employment_type'] : 'wage_earner'];
    }

    public function workDaysFrom(string $personId, string $from): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, work_date, status FROM tempo.work_day WHERE person_id = :person AND work_date >= :from ORDER BY work_date',
            ['person' => $personId, 'from' => $from],
        );

        return array_map(static fn (array $r): array => ['id' => self::text($r['id']), 'date' => self::text($r['work_date']), 'status' => self::text($r['status'])], $rows);
    }

    public function validStored(string $workDayId): array
    {
        $ids = $this->connection->fetchFirstColumn('SELECT id FROM tempo.valid_clock_event WHERE work_day_id = :day ORDER BY client_time, received_at', ['day' => $workDayId]);

        return array_values(array_filter(array_map(fn (mixed $id): ?StoredClockEvent => \is_string($id) ? $this->store->find($id) : null, $ids)));
    }

    public function lastSiteId(string $personId): ?string
    {
        $id = $this->connection->fetchOne(
            'SELECT e.site_id FROM tempo.valid_clock_event e JOIN tempo.site s ON s.id = e.site_id AND s.archived_at IS NULL
              WHERE e.person_id = :person ORDER BY e.client_time DESC LIMIT 1',
            ['person' => $personId],
        );

        return \is_string($id) ? $id : null;
    }

    private static function text(mixed $value): string
    {
        return \is_string($value) ? $value : '';
    }
}
