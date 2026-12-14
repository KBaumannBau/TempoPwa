<?php

declare(strict_types=1);

namespace App\TimeTracking\Domain;

/**
 * Calculates a work day from its valid clock events (TempoVibe zeit.ts, rechneTag). The phone only shows a preview
 * with the same rules; this result counts.
 *
 * Pause rule § 4 ArbZG: more than 6 h work needs 30 min, more than 9 h 45 min pause, in blocks of at least 15 min.
 * Missing pause is deducted at the end of the day, at most down to 6 h or 9 h. A smoking break is a pause of a fixed
 * SMOKING_BREAK_MINUTES that ends earlier with the next event (resume, pause, end).
 */
final class DayCalculator
{
    /** A shift cannot run longer (10 h work by ArbZG plus pauses and a buffer) */
    public const SHIFT_MAX_HOURS = 16;
    public const SMOKING_BREAK_MINUTES = 5;

    private float $work = 0.0;
    private float $pauseTotal = 0.0;
    /** @var list<array{from: \DateTimeImmutable, to: ?\DateTimeImmutable, minutes: float, smoking: bool}> */
    private array $pauses = [];
    /** @var array<string, float> */
    private array $perSite = [];
    private ?int $mark = null;
    private ?ClockEvent $pauseStart = null;
    private ?string $site = null;

    private function __construct()
    {
    }

    /** @param list<ClockEvent> $events valid events of the day */
    public static function calculate(array $events, \DateTimeImmutable $now): DayResult
    {
        usort($events, static fn (ClockEvent $a, ClockEvent $b): int => $a->time <=> $b->time);

        return (new self())->run(self::withSmokingBreakEnds($events, $now), $now);
    }

    /** @param list<ClockEvent> $events sorted, with the ends of smoking breaks */
    private function run(array $events, \DateTimeImmutable $now): DayResult
    {
        $nowTs = $now->getTimestamp();
        $state = DayState::Off;
        $lastSite = null;
        foreach ($events as $e) {
            $t = $e->time->getTimestamp();
            if ($e->siteId !== null) {
                $lastSite = $e->siteId;
            }
            switch ($e->kind) {
                case ClockEventKind::Switch:
                    $this->book($t);
                    $this->site = $e->siteId ?? $this->site;
                    if ($state === DayState::Working) {
                        $this->mark = $t;
                    }
                    break;
                case ClockEventKind::Start:
                case ClockEventKind::Resume:
                    if ($state === DayState::Working) {
                        break; // tapped twice: the time runs on
                    }
                    $this->site = $e->siteId ?? $this->site;
                    $this->closePause($e);
                    $this->mark = $t;
                    $state = DayState::Working;
                    break;
                case ClockEventKind::Pause:
                    if ($state === DayState::Off || $state === DayState::Finished) {
                        break;
                    }
                    $this->book($t);
                    $this->closePause($e); // a pause during a smoking break ends the smoking break here
                    $this->mark = null;
                    $this->pauseStart = $e;
                    $state = DayState::Pause;
                    break;
                case ClockEventKind::End:
                    if ($state === DayState::Off) {
                        break;
                    }
                    $this->book($t);
                    $this->closePause($e);
                    $this->mark = null;
                    $state = DayState::Finished;
                    break;
            }
        }

        $firstTs = isset($events[0]) ? $events[0]->time->getTimestamp() : $nowTs;
        $running = $state === DayState::Working || $state === DayState::Pause;
        $endMissing = $running && $nowTs - $firstTs > self::SHIFT_MAX_HOURS * 3600;
        $smokingEndsAt = null;
        if (!$endMissing && $state === DayState::Working && $this->mark !== null && $nowTs > $this->mark) {
            $this->book($nowTs);
        }
        if (!$endMissing && $state === DayState::Pause && $this->pauseStart !== null) {
            $minutes = max(0, $nowTs - $this->pauseStart->time->getTimestamp()) / 60;
            $this->pauseTotal += $minutes;
            $this->pauses[] = ['from' => $this->pauseStart->time, 'to' => null, 'minutes' => $minutes, 'smoking' => $this->pauseStart->smoking];
            if ($this->pauseStart->smoking) {
                $smokingEndsAt = $this->pauseStart->time->modify('+'.self::SMOKING_BREAK_MINUTES.' minutes');
            }
        }

        $legal = 0.0;
        foreach ($this->pauses as $p) {
            $legal += $p['minutes'] >= 15 ? $p['minutes'] : 0.0;
        }
        $auto = $state === DayState::Finished ? self::autoPause($this->work, $legal) : 0.0;
        if ($auto > 0) {
            $this->work -= $auto;
            $this->pauseTotal += $auto;
            arsort($this->perSite);
            $largest = array_key_first($this->perSite);
            if ($largest !== null) {
                $this->perSite[$largest] -= $auto;
            }
        }

        $start = null;
        $end = null;
        foreach ($events as $e) {
            if ($start === null && $e->kind === ClockEventKind::Start) {
                $start = $e->time;
            }
            if ($e->kind === ClockEventKind::End) {
                $end = $e->time;
            }
        }

        return new DayResult(
            $state,
            $start,
            $state === DayState::Finished ? $end : null,
            (int) round($this->work),
            (int) round($this->pauseTotal),
            array_map(static fn (array $p): array => [...$p, 'minutes' => (int) round($p['minutes'])], $this->pauses),
            (int) round($legal),
            (int) $auto,
            array_map(static fn (float $m): int => (int) round($m), $this->perSite),
            $endMissing,
            $smokingEndsAt,
            $lastSite,
        );
    }

    /** Missing legal pause at the end of the day: up to 30 min above 6 h, up to 45 min above 9 h, never below 6 h or 9 h */
    private static function autoPause(float $work, float $legal): float
    {
        $auto = 0.0;
        if ($work > 360 && $legal < 30) {
            $auto = min(30 - $legal, $work - 360);
        }
        $rest = $work - $auto;
        $sofar = $legal + $auto;
        if ($rest > 540 && $sofar < 45) {
            $auto += min(45 - $sofar, $rest - 540);
        }

        return round($auto);
    }

    private function book(int $until): void
    {
        if ($this->mark === null) {
            return;
        }
        $minutes = max(0, $until - $this->mark) / 60;
        $this->work += $minutes;
        $key = $this->site ?? '';
        $this->perSite[$key] = ($this->perSite[$key] ?? 0.0) + $minutes;
    }

    private function closePause(ClockEvent $at): void
    {
        if ($this->pauseStart === null) {
            return;
        }
        $minutes = max(0, $at->time->getTimestamp() - $this->pauseStart->time->getTimestamp()) / 60;
        $this->pauseTotal += $minutes;
        $this->pauses[] = ['from' => $this->pauseStart->time, 'to' => $at->time, 'minutes' => $minutes, 'smoking' => $this->pauseStart->smoking];
        $this->pauseStart = null;
    }

    /**
     * A smoking break ends by itself after SMOKING_BREAK_MINUTES: if no other event comes before, a resume is added
     * at that time (only when it has passed; a running smoking break stays a pause).
     *
     * @param list<ClockEvent> $events sorted
     *
     * @return list<ClockEvent>
     */
    private static function withSmokingBreakEnds(array $events, \DateTimeImmutable $now): array
    {
        $result = [];
        foreach ($events as $i => $e) {
            $result[] = $e;
            if ($e->kind !== ClockEventKind::Pause || !$e->smoking) {
                continue;
            }
            $end = $e->time->modify('+'.self::SMOKING_BREAK_MINUTES.' minutes');
            $next = $events[$i + 1] ?? null;
            if (($next === null || $next->time > $end) && $end <= $now) {
                $result[] = new ClockEvent($e->id.':end', ClockEventKind::Resume, $end, $e->siteId, true);
            }
        }

        return $result;
    }
}
