<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Doctrine;

use App\Access\Application\Admin\TechnicalLog;
use App\Access\Application\Admin\TechnicalLogEntry;
use Doctrine\DBAL\Connection;

final readonly class DbalTechnicalLog implements TechnicalLog
{
    public function __construct(private Connection $connection)
    {
    }

    public function recent(int $limit): array
    {
        // Subject: the person of the record (key person_id, or the column person_id of the row), or role · permission of a right
        $rows = $this->connection->fetchAllAssociative(
            "SELECT e.id, e.occurred_at, e.channel, e.action, e.table_name, e.old_values, e.new_values,
                    actor.first_name || ' ' || actor.last_name AS actor,
                    coalesce(subject.first_name || ' ' || subject.last_name, role.label || ' · ' || coalesce(e.new_values->>'permission', e.old_values->>'permission')) AS subject
               FROM audit.entry e
               LEFT JOIN tempo.person actor ON actor.id = e.person_id
               LEFT JOIN tempo.person subject ON subject.id::text = coalesce(
                    CASE WHEN e.record_id ~ '^[0-9a-f-]{36}$' AND e.table_name IN ('account', 'person', 'person_role') THEN e.record_id END,
                    e.new_values->>'person_id', e.old_values->>'person_id')
               LEFT JOIN tempo.role role ON e.table_name = 'role_permission' AND role.key = e.record_id
              WHERE e.kind = 'technical'
              ORDER BY e.id DESC
              LIMIT :limit",
            ['limit' => max(1, min($limit, 500))],
        );

        return array_map(static function (array $row): TechnicalLogEntry {
            $old = self::values($row['old_values']);
            $new = self::values($row['new_values']);
            $event = null;
            $changes = [];
            if ($row['action'] === 'SIGN_IN') {
                $event = \is_string($new['event'] ?? null) ? $new['event'] : null;
                unset($new['event']);
                foreach ($new as $field => $value) {
                    $changes[] = ['field' => $field, 'old' => null, 'new' => self::text($value)];
                }
            } else {
                foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $field) {
                    $before = self::text($old[$field] ?? null);
                    $after = self::text($new[$field] ?? null);
                    if ($row['action'] !== 'UPDATE' || $before !== $after) {
                        $changes[] = ['field' => (string) $field, 'old' => $before, 'new' => $after];
                    }
                }
            }

            return new TechnicalLogEntry(
                (int) (is_numeric($row['id']) ? $row['id'] : 0),
                new \DateTimeImmutable(\is_string($row['occurred_at']) ? $row['occurred_at'] : 'now'),
                \is_string($row['actor']) ? $row['actor'] : null,
                \is_string($row['channel']) ? $row['channel'] : null,
                \is_string($row['action']) ? $row['action'] : '',
                \is_string($row['table_name']) ? $row['table_name'] : '',
                \is_string($row['subject']) ? $row['subject'] : null,
                $event,
                $changes,
            );
        }, $rows);
    }

    /** @return array<string, mixed> */
    private static function values(mixed $json): array
    {
        $values = \is_string($json) ? json_decode($json, true) : null;

        return \is_array($values) ? array_filter($values, static fn ($key): bool => \is_string($key), \ARRAY_FILTER_USE_KEY) : [];
    }

    private static function text(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            \is_string($value) => $value,
            \is_bool($value) => $value ? 'true' : 'false',
            \is_int($value), \is_float($value) => (string) $value,
            default => json_encode($value, \JSON_UNESCAPED_UNICODE) ?: null,
        };
    }
}
