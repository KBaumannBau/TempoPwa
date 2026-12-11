<?php

declare(strict_types=1);

namespace App\Access\Application\Admin;

/**
 * One technical entry of the audit log for the admin (TempoVibe techLog: sign-ins and changes to access and rights,
 * no business content). Values ending in _hash or _secret are already masked by the database.
 */
final readonly class TechnicalLogEntry
{
    /**
     * @param list<array{field: string, old: ?string, new: ?string}> $changes
     */
    public function __construct(
        public int $id,
        public \DateTimeImmutable $occurredAt,
        public ?string $actor,
        public ?string $channel,
        public string $action,
        public string $table,
        public ?string $subject,
        public ?string $event,
        public array $changes,
    ) {
    }
}
