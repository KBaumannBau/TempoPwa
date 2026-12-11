<?php

declare(strict_types=1);

namespace App\Staff\Infrastructure\Doctrine;

use App\Staff\Application\EmployeeChanges;
use App\Staff\Application\NewEmployee;
use App\Staff\Application\StaffDirectory;
use App\Staff\Application\StaffMember;
use App\Staff\Domain\ChildBirthMonth;
use App\Staff\Domain\WorkingTime;
use Doctrine\DBAL\Connection;

final readonly class DbalStaffDirectory implements StaffDirectory
{
    private const CURRENT_ROLE = 'r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date)';
    /** The row valid today, or the first one to come (employee not entered yet) */
    private const CURRENT_FIRST = 'v.valid_from <= current_date DESC, CASE WHEN v.valid_from <= current_date THEN v.valid_from END DESC, v.valid_from';
    private const WORKING_TIME = "json_build_object('validFrom', w.valid_from, 'employmentType', coalesce(w.employment_type, p.employment_type), 'targetMonThu', w.target_mon_thu, 'targetFri', w.target_fri, 'weeklyHours', w.weekly_hours)";

    public function __construct(private Connection $connection)
    {
    }

    public function all(): array
    {
        return $this->select('', []);
    }

    public function find(string $personId): ?StaffMember
    {
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $personId)) {
            return null;
        }

        return $this->select('AND p.id = :id', ['id' => $personId])[0] ?? null;
    }

    public function nextPersonnelNumber(): string
    {
        $this->connection->executeStatement('SELECT pg_advisory_xact_lock(4712)');
        $max = $this->connection->fetchOne("SELECT coalesce(max(personnel_number::int), 0) FROM tempo.person WHERE personnel_number ~ '^[0-9]{1,9}$'");

        return str_pad((string) ((is_numeric($max) ? (int) $max : 0) + 1), 4, '0', \STR_PAD_LEFT);
    }

    public function emailTaken(string $email, ?string $exceptPersonId = null): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT EXISTS (SELECT 1 FROM tempo.account WHERE lower(email) = lower(:email) AND person_id IS DISTINCT FROM CAST(:except AS uuid))',
            ['email' => $email, 'except' => $exceptPersonId],
        );
    }

    public function isAssignableRole(string $role): bool
    {
        return (bool) $this->connection->fetchOne('SELECT EXISTS (SELECT 1 FROM tempo.role WHERE key = :role AND own_staff)', ['role' => $role]);
    }

    public function create(string $personId, string $personnelNumber, NewEmployee $employee, WorkingTime $workingTime, int $vacationDays, string $by): void
    {
        $entry = $employee->entryDate->format('Y-m-d');
        $this->connection->insert('tempo.person', [
            'id' => $personId, 'personnel_number' => $personnelNumber, 'first_name' => $employee->firstName, 'last_name' => $employee->lastName,
            'employment_type' => $employee->employmentType->value, 'entry_date' => $entry, 'contact_phone' => $employee->contactPhone, 'created_by' => $by,
        ]);
        $this->connection->insert('tempo.person_role', ['person_id' => $personId, 'role' => $employee->role, 'granted_by' => $by]);
        $this->setWorkingTime($personId, $employee->entryDate, $workingTime, $by);
        $this->connection->insert('tempo.person_vacation_entitlement', ['person_id' => $personId, 'valid_from' => $entry, 'days_per_year' => $vacationDays, 'changed_by' => $by]);
    }

    public function change(string $personId, EmployeeChanges $changes, string $by): void
    {
        $this->connection->executeStatement(
            'UPDATE tempo.person SET contact_phone = :phone, exit_date = :exit, under_18 = :u18, single_parent = :single, uses_app = :app WHERE id = :id',
            ['id' => $personId, 'phone' => $changes->contactPhone, 'exit' => $changes->exitDate?->format('Y-m-d'),
             'u18' => $changes->under18, 'single' => $changes->singleParent, 'app' => $changes->usesApp],
            ['u18' => 'boolean', 'single' => 'boolean', 'app' => 'boolean'],
        );

        // Vacation: applies at once, a new row from today (or from the entry, if it is still to come) unless the days stay the same
        $current = $this->connection->fetchOne(
            'SELECT days_per_year FROM tempo.person_vacation_entitlement v WHERE person_id = :id ORDER BY '.self::CURRENT_FIRST.' LIMIT 1',
            ['id' => $personId],
        );
        if (!is_numeric($current) || (float) $current !== (float) $changes->vacationDaysPerYear) {
            $this->connection->executeStatement(
                'INSERT INTO tempo.person_vacation_entitlement (person_id, valid_from, days_per_year, changed_by)
                 VALUES (:id, greatest(current_date, (SELECT min(valid_from) FROM tempo.person_vacation_entitlement WHERE person_id = :id)), :days, :by)
                 ON CONFLICT (person_id, valid_from) DO UPDATE SET days_per_year = :days, changed_by = :by, changed_at = now()',
                ['id' => $personId, 'days' => $changes->vacationDaysPerYear, 'by' => $by],
            );
        }

        // Children: nothing is deleted, a removed child gets removed_at
        $wanted = array_values(array_unique(array_map(static fn (ChildBirthMonth $c): string => $c->date(), $changes->children)));
        $existing = $this->connection->fetchAllAssociative('SELECT id, birth_month::text AS month FROM tempo.person_child WHERE person_id = :id AND removed_at IS NULL', ['id' => $personId]);
        foreach ($existing as $row) {
            $index = array_search($row['month'], $wanted, true);
            if ($index === false) {
                $this->connection->executeStatement('UPDATE tempo.person_child SET removed_at = now(), removed_by = :by WHERE id = :child', ['child' => $row['id'], 'by' => $by]);
            } else {
                unset($wanted[$index]);
            }
        }
        foreach ($wanted as $month) {
            $this->connection->insert('tempo.person_child', ['person_id' => $personId, 'birth_month' => $month, 'created_by' => $by]);
        }
    }

    public function setWorkingTime(string $personId, \DateTimeImmutable $validFrom, WorkingTime $workingTime, string $by): void
    {
        $this->connection->executeStatement(
            'INSERT INTO tempo.person_working_time (person_id, valid_from, target_mon_thu, target_fri, weekly_hours, employment_type, changed_by)
             VALUES (:id, :from, :monThu, :fri, :weekly, :type, :by)
             ON CONFLICT (person_id, valid_from) DO UPDATE SET target_mon_thu = :monThu, target_fri = :fri, weekly_hours = :weekly,
                    employment_type = :type, changed_by = :by, changed_at = now()',
            ['id' => $personId, 'from' => $validFrom->format('Y-m-d'), 'monThu' => $workingTime->targetMonThu, 'fri' => $workingTime->targetFri,
             'weekly' => $workingTime->weeklyHours, 'type' => $workingTime->employmentType->value, 'by' => $by],
        );
    }

    public function setSickNoteDayOne(string $personId, bool $required): void
    {
        $this->connection->executeStatement('UPDATE tempo.person SET sick_note_day_one = :required WHERE id = :id', ['id' => $personId, 'required' => $required], ['required' => 'boolean']);
    }

    public function transactional(\Closure $work): void
    {
        $this->connection->beginTransaction();
        try {
            $work();
            $this->connection->commit();
        } catch (\Throwable $e) {
            $this->connection->rollBack();

            throw $e;
        }
    }

    /**
     * @param array<string, string> $params
     *
     * @return list<StaffMember>
     */
    private function select(string $where, array $params): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT p.id, p.personnel_number, p.first_name, p.last_name, p.entry_date::text AS entry_date, p.exit_date::text AS exit_date,
                    p.under_18, p.single_parent, p.uses_app, p.sick_note_day_one, p.contact_phone, p.employment_type,
                    a.email, a.status,
                    (SELECT r.role FROM tempo.person_role r WHERE r.person_id = p.id AND '.self::CURRENT_ROLE.' ORDER BY r.granted_at DESC LIMIT 1) AS role,
                    (SELECT json_build_object(\'issuedAt\', i.issued_at, \'validUntil\', i.valid_until) FROM tempo.invitation i
                      WHERE i.person_id = p.id AND i.used_at IS NULL AND i.revoked_at IS NULL ORDER BY i.issued_at DESC LIMIT 1) AS letter,
                    (SELECT '.self::WORKING_TIME.' FROM tempo.person_working_time w WHERE w.person_id = p.id AND w.valid_from <= current_date ORDER BY w.valid_from DESC LIMIT 1) AS working_time,
                    (SELECT coalesce(json_agg('.self::WORKING_TIME.' ORDER BY w.valid_from), \'[]\') FROM tempo.person_working_time w WHERE w.person_id = p.id AND w.valid_from > current_date) AS planned_working_times,
                    (SELECT v.days_per_year FROM tempo.person_vacation_entitlement v WHERE v.person_id = p.id ORDER BY '.self::CURRENT_FIRST.' LIMIT 1) AS vacation,
                    (SELECT coalesce(json_agg(to_char(c.birth_month, \'MM/YYYY\') ORDER BY c.birth_month), \'[]\') FROM tempo.person_child c WHERE c.person_id = p.id AND c.removed_at IS NULL) AS children
               FROM tempo.person p
               LEFT JOIN tempo.account a ON a.person_id = p.id
              WHERE p.employment_type IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM tempo.person_role r JOIN tempo.role k ON k.key = r.role
                                 WHERE r.person_id = p.id AND (NOT k.own_staff OR r.role IN (\'management\', \'admin\')) AND '.self::CURRENT_ROLE.')
                '.$where.'
              ORDER BY p.last_name, p.first_name',
            $params,
        );

        return array_map(function (array $row): StaffMember {
            $letter = self::json($row['letter']);
            $workingTime = self::workingTime(self::json($row['working_time']));
            $children = self::json($row['children']);

            return new StaffMember(
                self::text($row['id']) ?? '',
                self::text($row['personnel_number']),
                self::text($row['first_name']) ?? '',
                self::text($row['last_name']) ?? '',
                self::text($row['role']),
                $workingTime['employmentType'] ?? self::text($row['employment_type']) ?? 'wage_earner',
                self::text($row['entry_date']),
                self::text($row['exit_date']),
                (bool) $row['under_18'],
                (bool) $row['single_parent'],
                (bool) $row['uses_app'],
                (bool) $row['sick_note_day_one'],
                self::text($row['contact_phone']),
                self::text($row['email']),
                self::text($row['status']),
                self::text($letter['issuedAt'] ?? null),
                self::text($letter['validUntil'] ?? null),
                $workingTime,
                array_values(array_filter(array_map(static fn (mixed $w): ?array => \is_array($w) ? self::workingTime($w) : null, self::json($row['planned_working_times'])))),
                is_numeric($row['vacation']) ? (float) $row['vacation'] : null,
                array_values(array_filter($children, 'is_string')),
            );
        }, $rows);
    }

    /**
     * @param array<mixed> $value
     *
     * @return array{validFrom: string, employmentType: string, targetMonThu: float, targetFri: float, weeklyHours: ?float}|null
     */
    private static function workingTime(array $value): ?array
    {
        if (!\is_string($value['validFrom'] ?? null)) {
            return null;
        }

        return [
            'validFrom' => $value['validFrom'],
            'employmentType' => \is_string($value['employmentType'] ?? null) ? $value['employmentType'] : 'wage_earner',
            'targetMonThu' => is_numeric($value['targetMonThu'] ?? null) ? (float) $value['targetMonThu'] : 0.0,
            'targetFri' => is_numeric($value['targetFri'] ?? null) ? (float) $value['targetFri'] : 0.0,
            'weeklyHours' => is_numeric($value['weeklyHours'] ?? null) ? (float) $value['weeklyHours'] : null,
        ];
    }

    /** @return array<mixed> */
    private static function json(mixed $value): array
    {
        $decoded = \is_string($value) ? json_decode($value, true) : null;

        return \is_array($decoded) ? $decoded : [];
    }

    private static function text(mixed $value): ?string
    {
        return \is_string($value) ? $value : null;
    }
}
