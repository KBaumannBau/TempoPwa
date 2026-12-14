<?php

declare(strict_types=1);

namespace App\TimeTracking\Domain;

/** A valid clock event as the calculation needs it (TempoVibe Stempelung). */
final readonly class ClockEvent
{
    public function __construct(
        public string $id,
        public ClockEventKind $kind,
        public \DateTimeImmutable $time,
        public ?string $siteId = null,
        public bool $smoking = false,
    ) {
    }
}
