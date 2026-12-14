<?php

declare(strict_types=1);

namespace App\TimeTracking\Infrastructure\Doctrine;

use App\TimeTracking\Application\ClockEventStore;
use App\TimeTracking\Application\StoredClockEvent;
use App\TimeTracking\Domain\ClockEvent;
use App\TimeTracking\Domain\ClockEventKind;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/**
 * Clock events with SQL: append only, INSERT … ON CONFLICT DO NOTHING for the idempotent id from the phone
 * (docs/pwa/offline.md, 4.3). The rows are events, not changing entities, so there is no ORM mapping.
 */
final readonly class DbalClockEventStore implements ClockEventStore
{
    /** Work days are kept as long as the longest retention (8 years, to be confirmed with the payroll office) */
    private const RETENTION = '8 years';

    public function __construct(private Connection $connection)
    {
    }

    public function find(string $id): ?StoredClockEvent
    {
        if (!Uuid::isValid($id)) {
            return null;
        }
        $row = $this->connection->fetchAssociative(
            'SELECT e.*, d.work_date FROM tempo.clock_event e JOIN tempo.work_day d ON d.id = e.work_day_id WHERE e.id = :id',
            ['id' => $id],
        );

        return $row === false ? null : new StoredClockEvent(
            self::text($row['id']), self::text($row['person_id']), self::text($row['work_day_id']), self::text($row['work_date']),
            self::text($row['kind']), new \DateTimeImmutable(self::text($row['client_time'])), new \DateTimeImmutable(self::text($row['received_at'])),
            self::optional($row['site_id']), (bool) $row['smoking'], (bool) $row['chosen_by_hand'], self::optional($row['reason']),
            self::text($row['origin']), self::optional($row['replaces_id']), (bool) $row['cancelled'],
        );
    }

    public function workDay(string $personId, string $date): string
    {
        $this->connection->executeStatement(
            "INSERT INTO tempo.work_day (person_id, work_date, delete_on) VALUES (:person, :date, (:date::date + interval '".self::RETENTION."')::date)
             ON CONFLICT (person_id, work_date) DO NOTHING",
            ['person' => $personId, 'date' => $date],
        );

        return self::text($this->connection->fetchOne('SELECT id FROM tempo.work_day WHERE person_id = :person AND work_date = :date', ['person' => $personId, 'date' => $date]));
    }

    public function latestWorkDay(string $personId, string $onOrBefore): ?array
    {
        $row = $this->connection->fetchAssociative(
            'SELECT id, work_date FROM tempo.work_day WHERE person_id = :person AND work_date <= :date ORDER BY work_date DESC LIMIT 1',
            ['person' => $personId, 'date' => $onOrBefore],
        );

        return $row === false ? null : ['id' => self::text($row['id']), 'date' => self::text($row['work_date'])];
    }

    public function validEvents(string $workDayId): array
    {
        return self::events($this->connection->fetchAllAssociative(
            'SELECT id, kind, client_time, site_id, smoking FROM tempo.valid_clock_event WHERE work_day_id = :day ORDER BY client_time, received_at',
            ['day' => $workDayId],
        ));
    }

    public function append(StoredClockEvent $event, ?string $deviceId, ?string $clientTimeIso): bool
    {
        return $this->connection->executeStatement(
            'INSERT INTO tempo.clock_event (id, work_day_id, person_id, kind, client_time, client_time_iso, received_at, site_id, location,
                    reason, chosen_by_hand, smoking, origin, device_id, recorded_by, replaces_id, cancelled)
             VALUES (:id, :day, :person, :kind, :time, :iso, :received, :site, :location, :reason, :by_hand, :smoking, :origin, :device, :person,
                    :replaces, :cancelled)
             ON CONFLICT (id) DO NOTHING',
            [
                'id' => $event->id, 'day' => $event->workDayId, 'person' => $event->personId, 'kind' => $event->kind,
                'time' => $event->clientTime->format(\DATE_ATOM), 'iso' => $clientTimeIso, 'received' => $event->receivedAt->format(\DATE_ATOM),
                'site' => $event->siteId, 'location' => 'none', 'reason' => $event->reason, 'by_hand' => $event->chosenByHand ? 'true' : 'false',
                'smoking' => $event->smoking ? 'true' : 'false', 'origin' => $event->origin, 'device' => $deviceId,
                'replaces' => $event->replacesId, 'cancelled' => $event->cancelled ? 'true' : 'false',
            ],
        ) === 1;
    }

    public function siteIsActive(string $siteId): bool
    {
        return Uuid::isValid($siteId) && $this->connection->fetchOne('SELECT 1 FROM tempo.site WHERE id = :id AND archived_at IS NULL', ['id' => $siteId]) !== false;
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return list<ClockEvent>
     */
    public static function events(array $rows): array
    {
        return array_map(static fn (array $row): ClockEvent => new ClockEvent(
            self::text($row['id']),
            ClockEventKind::from(self::text($row['kind'])),
            new \DateTimeImmutable(self::text($row['client_time'])),
            self::optional($row['site_id']),
            (bool) $row['smoking'],
        ), $rows);
    }

    private static function text(mixed $value): string
    {
        return \is_string($value) ? $value : (\is_scalar($value) ? (string) $value : '');
    }

    private static function optional(mixed $value): ?string
    {
        return \is_string($value) ? $value : null;
    }
}
