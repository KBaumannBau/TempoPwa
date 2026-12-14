<?php

declare(strict_types=1);

namespace App\TimeTracking\Application;

use App\TimeTracking\Domain\ClockEvent;
use App\TimeTracking\Domain\ClockEventKind;
use App\TimeTracking\Domain\DayCalculator;
use App\TimeTracking\Domain\DayState;
use Psr\Clock\ClockInterface;

/** The own day for the clock screen (TempoVibe Heute): server state, the phone adds its outbox as a preview. */
final readonly class TodayQuery
{
    /** Days back in which a missing end is pointed out (TempoVibe: last 10 days) */
    private const END_MISSING_DAYS = 10;

    public function __construct(private TodayReader $reader, private ClockInterface $clock)
    {
    }

    public function forPerson(string $personId): TodaySnapshot
    {
        $now = $this->clock->now();
        $today = $now->setTimezone(new \DateTimeZone(ClockIn::TIMEZONE))->format('Y-m-d');
        $person = $this->reader->person($personId) ?? ['firstName' => '', 'employmentType' => 'wage_earner'];
        $from = (new \DateTimeImmutable($today))->modify('-'.self::END_MISSING_DAYS.' days')->format('Y-m-d');

        $current = ['date' => $today, 'status' => 'open', 'events' => [], 'result' => DayCalculator::calculate([], $now)];
        $endMissing = [];
        foreach ($this->reader->workDaysFrom($personId, $from) as $day) {
            $stored = $this->reader->validStored($day['id']);
            $result = DayCalculator::calculate(self::domain($stored), $now);
            $running = $result->state === DayState::Working || $result->state === DayState::Pause;
            if ($day['date'] === $today || ($running && !$result->endMissing)) {
                $current = ['date' => $day['date'], 'status' => $day['status'], 'events' => $stored, 'result' => $result];
            } elseif ($result->endMissing && $day['status'] === 'open') {
                $endMissing[] = $day['date'];
            }
        }

        return new TodaySnapshot(
            $today, $now, $person['firstName'], $person['employmentType'], $current['date'], $current['status'],
            $current['events'], $current['result'], $this->reader->lastSiteId($personId), $endMissing,
        );
    }

    /**
     * @param list<StoredClockEvent> $stored
     *
     * @return list<ClockEvent>
     */
    public static function domain(array $stored): array
    {
        return array_map(static fn (StoredClockEvent $e): ClockEvent => new ClockEvent($e->id, ClockEventKind::from($e->kind), $e->clientTime, $e->siteId, $e->smoking), $stored);
    }
}
