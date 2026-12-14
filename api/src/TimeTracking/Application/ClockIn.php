<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

use App\TimeTracking\Domain\ClockEventKind;
use App\TimeTracking\Domain\DayCalculator;
use App\TimeTracking\Domain\DayState;
use Psr\Clock\ClockInterface;

/**
 * Clocking from the phone (docs/pwa/offline.md): every event has its id from the phone and is stored once. The
 * server decides the work day from the phone time in German time; a shift over midnight stays on the day of its
 * start. Events that come late are kept and marked "sent_later", not rejected.
 */
final readonly class ClockIn
{
    public const TIMEZONE = 'Europe/Berlin';
    /** Later than this after the phone time, an event counts as sent later (from the outbox) */
    private const SENT_LATER_SECONDS = 120;
    private const FUTURE_TOLERANCE_SECONDS = 600;

    public function __construct(private ClockEventStore $store, private ClockInterface $clock)
    {
    }

    public function record(NewClockEvent $event, string $personId, ?string $deviceId): StoredClockEvent
    {
        $time = self::parse($event->clientTime);
        $existing = $this->store->find($event->id);
        if ($existing !== null) {
            return $existing->personId === $personId && $existing->sameAs($event, $time) ? $existing : throw ClockRejected::conflict();
        }

        $now = $this->clock->now();
        if ($time->getTimestamp() > $now->getTimestamp() + self::FUTURE_TOLERANCE_SECONDS) {
            throw ClockRejected::inFuture();
        }
        if (\in_array($event->kind, [ClockEventKind::Start, ClockEventKind::Switch], true) && $event->siteId === null) {
            throw ClockRejected::siteRequired();
        }
        if ($event->siteId !== null && !$this->store->siteIsActive($event->siteId)) {
            throw ClockRejected::siteInvalid();
        }

        [$dayId, $date] = $this->dayFor($personId, $time);
        $stored = new StoredClockEvent(
            $event->id, $personId, $dayId, $date, $event->kind->value, $time, $now, $event->siteId,
            $event->kind === ClockEventKind::Pause && $event->smoking, $event->chosenByHand, self::text($event->reason),
            $now->getTimestamp() - $time->getTimestamp() > self::SENT_LATER_SECONDS ? 'sent_later' : 'clocked', null, false,
        );
        if (!$this->store->append($stored, $deviceId, $event->clientTime)) {
            return $this->store->find($event->id) ?? throw ClockRejected::conflict();
        }

        return $stored;
    }

    /** Takes back a smoking break tapped by mistake: a new row replaces it as cancelled (nothing is deleted) */
    public function undoSmokingBreak(string $smokingBreakId, string $undoId, string $personId, ?string $deviceId): StoredClockEvent
    {
        $existing = $this->store->find($undoId);
        if ($existing !== null) {
            return $existing->personId === $personId && $existing->replacesId === $smokingBreakId ? $existing : throw ClockRejected::conflict();
        }
        $break = $this->store->find($smokingBreakId);
        if ($break === null || $break->personId !== $personId) {
            throw ClockRejected::notFound();
        }
        $now = $this->clock->now();
        $valid = $this->store->validEvents($break->workDayId);
        $result = DayCalculator::calculate($valid, $now);
        $last = end($valid);
        if (!$break->smoking || $break->kind !== ClockEventKind::Pause->value || $result->smokingEndsAt === null || $last === false || $last->id !== $break->id) {
            throw ClockRejected::notUndoable();
        }
        $undo = new StoredClockEvent(
            $undoId, $personId, $break->workDayId, $break->workDate, $break->kind, $break->clientTime, $now, $break->siteId,
            true, $break->chosenByHand, null, 'clocked', $break->id, true,
        );
        if (!$this->store->append($undo, $deviceId, null)) {
            throw ClockRejected::notUndoable();
        }

        return $undo;
    }

    /** @return array{0: string, 1: string} id and date of the work day */
    private function dayFor(string $personId, \DateTimeImmutable $time): array
    {
        $date = $time->setTimezone(new \DateTimeZone(self::TIMEZONE))->format('Y-m-d');
        $latest = $this->store->latestWorkDay($personId, $date);
        if ($latest !== null && $latest['date'] < $date) {
            $events = $this->store->validEvents($latest['id']);
            $result = DayCalculator::calculate($events, $time);
            $running = $result->state === DayState::Working || $result->state === DayState::Pause;
            if ($running && !$result->endMissing) {
                return [$latest['id'], $latest['date']];
            }
        }

        return [$this->store->workDay($personId, $date), $date];
    }

    public static function parse(string $iso): \DateTimeImmutable
    {
        $time = \DateTimeImmutable::createFromFormat(\DATE_ATOM, $iso) ?: \DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s.vP', $iso);
        if ($time === false) {
            throw ClockRejected::invalidTime();
        }

        return $time;
    }

    private static function text(?string $value): ?string
    {
        $value = $value !== null ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
