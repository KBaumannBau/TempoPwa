<?php

declare(strict_types=1);

namespace App\TimeTracking\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Infrastructure\Security\CurrentDevice;
use App\TimeTracking\Api\Resource\ClockEventRequest;
use App\TimeTracking\Api\Resource\ClockEventView;
use App\TimeTracking\Api\Resource\UndoRequest;
use App\TimeTracking\Application\ClockIn;
use App\TimeTracking\Application\NewClockEvent;
use App\TimeTracking\Domain\ClockEventKind;

/**
 * @implements ProcessorInterface<ClockEventRequest|UndoRequest, ClockEventView>
 */
final readonly class ClockProcessor implements ProcessorInterface
{
    public const CLOCK = 'mobile_clock';
    public const UNDO = 'mobile_clock_undo';

    public function __construct(private ClockIn $clockIn, private CurrentDevice $device)
    {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ClockEventView
    {
        $user = $this->device->require();
        if ($data instanceof UndoRequest) {
            $id = $uriVariables['id'] ?? '';

            return ClockEventView::of($this->clockIn->undoSmokingBreak(\is_string($id) ? $id : '', $data->eventId, $user->personId, $user->deviceId));
        }

        return ClockEventView::of($this->clockIn->record(
            new NewClockEvent($data->eventId, ClockEventKind::from($data->kind), $data->clientTime, $data->siteId, $data->smoking, $data->chosenByHand, $data->reason),
            $user->personId,
            $user->deviceId,
        ));
    }
}
