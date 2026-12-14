<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

/** A clock event as it is stored (also replaced and cancelling rows). */
final readonly class StoredClockEvent
{
    public function __construct(
        public string $id,
        public string $personId,
        public string $workDayId,
        public string $workDate,
        public string $kind,
        public \DateTimeImmutable $clientTime,
        public \DateTimeImmutable $receivedAt,
        public ?string $siteId,
        public bool $smoking,
        public bool $chosenByHand,
        public ?string $reason,
        public string $origin,
        public ?string $replacesId,
        public bool $cancelled,
    ) {
    }

    /** Same content as a new event with this id? (idempotent repeat from the outbox) */
    public function sameAs(NewClockEvent $event, \DateTimeImmutable $clientTime): bool
    {
        return $this->kind === $event->kind->value && $this->clientTime->getTimestamp() === $clientTime->getTimestamp()
            && $this->siteId === $event->siteId && $this->smoking === $event->smoking && $this->replacesId === null;
    }
}
