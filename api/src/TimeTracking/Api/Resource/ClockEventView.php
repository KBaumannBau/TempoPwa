<?php

declare(strict_types=1);

namespace App\TimeTracking\Api\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\Response;
use App\TimeTracking\Api\State\ClockProcessor;
use App\TimeTracking\Application\StoredClockEvent;

/**
 * Clocking on the phone (TempoVibe /ma/heute, docs/pwa/offline.md): every tap is an event with an id from the phone.
 * Sending it again (outbox) answers with the stored event.
 */
#[ApiResource(
    shortName: 'ClockEvent',
    operations: [
        new Post(
            uriTemplate: '/mobile/clock-events',
            input: ClockEventRequest::class,
            security: "is_granted('action:clock')",
            processor: ClockProcessor::class,
            openapi: new Operation(
                tags: ['Clocking'],
                summary: 'Clock: start, pause (also smoking break), resume, switch site, end',
                description: 'Idempotent by id. 409 `clock_event_conflict` (same id, other content); 422 `clock_event_in_future`, `site_required`, `site_invalid`, `client_time_invalid`.',
                responses: [409 => new Response('Same id with other content'), 422 => new Response('Not taken')],
            ),
            name: ClockProcessor::CLOCK,
        ),
        new Post(
            uriTemplate: '/mobile/clock-events/{id}/undo',
            input: UndoRequest::class,
            read: false,
            security: "is_granted('action:undoSmokingBreak')",
            processor: ClockProcessor::class,
            openapi: new Operation(
                tags: ['Clocking'],
                summary: 'Take back a running smoking break tapped by mistake (cancelled, not deleted)',
                responses: [404 => new Response('clock_event_not_found'), 409 => new Response('smoking_break_not_undoable or clock_event_conflict')],
            ),
            name: ClockProcessor::UNDO,
        ),
    ],
    formats: ['json' => ['application/json']],
)]
final readonly class ClockEventView
{
    public function __construct(
        #[ApiProperty(identifier: true, required: true)]
        public string $id,
        #[ApiProperty(required: true, example: 'start')]
        public string $kind,
        #[ApiProperty(required: true, description: 'Time on the phone (UTC)')]
        public \DateTimeImmutable $clientTime,
        #[ApiProperty(required: true)]
        public \DateTimeImmutable $receivedAt,
        #[ApiProperty(required: true)]
        public ?string $siteId,
        #[ApiProperty(required: true)]
        public bool $smoking,
        #[ApiProperty(required: true, description: 'clocked, sent_later (from the outbox), added, foreman_no_phone, correction', example: 'clocked')]
        public string $origin,
        #[ApiProperty(required: true, description: 'Work day (German time) the event belongs to')]
        public string $workDate,
        #[ApiProperty(required: true, description: 'This row takes back another one (undo)')]
        public ?string $replacesId,
    ) {
    }

    public static function of(StoredClockEvent $e): self
    {
        return new self($e->id, $e->kind, $e->clientTime, $e->receivedAt, $e->siteId, $e->smoking, $e->origin, $e->workDate, $e->replacesId);
    }
}
