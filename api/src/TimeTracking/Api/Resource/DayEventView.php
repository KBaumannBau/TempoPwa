<?php

declare(strict_types=1);

namespace App\TimeTracking\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use App\TimeTracking\Application\StoredClockEvent;

/** A valid clock event of the own day, embedded in Today (the phone calculates its preview from these). */
final readonly class DayEventView
{
    public function __construct(
        #[ApiProperty(required: true)]
        public string $id,
        #[ApiProperty(required: true, description: 'start, pause, resume, switch, end', example: 'start')]
        public string $kind,
        #[ApiProperty(required: true, description: 'Time on the phone (UTC)')]
        public \DateTimeImmutable $clientTime,
        #[ApiProperty(required: true)]
        public ?string $siteId,
        #[ApiProperty(required: true)]
        public bool $smoking,
        #[ApiProperty(required: true, description: 'clocked, sent_later, added, foreman_no_phone, correction')]
        public string $origin,
    ) {
    }

    public static function of(StoredClockEvent $e): self
    {
        return new self($e->id, $e->kind, $e->clientTime, $e->siteId, $e->smoking, $e->origin);
    }
}
