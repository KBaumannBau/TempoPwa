<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

use App\TimeTracking\Domain\ClockEventKind;

/** A clock event as the phone sends it (docs/pwa/offline.md, 4.1). */
final readonly class NewClockEvent
{
    public function __construct(
        public string $id,
        public ClockEventKind $kind,
        /** Time on the phone with its offset, e.g. 2026-12-14T06:58:00+01:00 */
        public string $clientTime,
        public ?string $siteId,
        public bool $smoking = false,
        public bool $chosenByHand = false,
        public ?string $reason = null,
    ) {
    }
}
