<?php

declare(strict_types=1);

namespace App\Tests\TimeTracking;

use App\TimeTracking\Domain\ClockEvent;
use App\TimeTracking\Domain\ClockEventKind;
use App\TimeTracking\Domain\DayCalculator;
use App\TimeTracking\Domain\DayState;
use PHPUnit\Framework\TestCase;

/** Calculation of a work day (TempoVibe zeit.ts, rechneTag). */
final class DayCalculatorTest extends TestCase
{
    private const A = 'site-a';
    private const B = 'site-b';

    public function testNothingClocked(): void
    {
        $r = DayCalculator::calculate([], self::at('12:00'));
        self::assertSame(DayState::Off, $r->state);
        self::assertSame(0, $r->workMinutes);
    }

    public function testRunningDayCountsUntilNow(): void
    {
        $r = DayCalculator::calculate([self::e('start', '07:00', self::A)], self::at('09:30'));
        self::assertSame(DayState::Working, $r->state);
        self::assertSame(150, $r->workMinutes);
        self::assertSame(self::A, $r->siteId);
        self::assertNull($r->end);
    }

    public function testPauseAndEndWithLegalPause(): void
    {
        $r = DayCalculator::calculate([
            self::e('start', '07:00', self::A), self::e('pause', '12:00'), self::e('resume', '12:30'), self::e('end', '16:00'),
        ], self::at('18:00'));
        self::assertSame(DayState::Finished, $r->state);
        self::assertSame(510, $r->workMinutes);
        self::assertSame(30, $r->pauseMinutes);
        self::assertSame(30, $r->legalPauseMinutes);
        self::assertSame(0, $r->autoPauseMinutes);
        self::assertSame([self::A => 510], $r->minutesPerSite);
    }

    public function testMissingPauseIsDeductedAtTheEnd(): void
    {
        // 9 h without pause: 30 min deducted (not below 6 h), above 9 h it would be 45
        $r = DayCalculator::calculate([self::e('start', '07:00', self::A), self::e('end', '16:00')], self::at('18:00'));
        self::assertSame(30, $r->autoPauseMinutes);
        self::assertSame(510, $r->workMinutes);
        // 6 h 10 min: only the 10 minutes above 6 h
        $r = DayCalculator::calculate([self::e('start', '07:00', self::A), self::e('end', '13:10')], self::at('18:00'));
        self::assertSame(10, $r->autoPauseMinutes);
        self::assertSame(360, $r->workMinutes);
    }

    public function testShortPausesDoNotCountAsLegalPause(): void
    {
        $r = DayCalculator::calculate([
            self::e('start', '07:00', self::A), self::e('pause', '09:00'), self::e('resume', '09:10'), self::e('end', '15:00'),
        ], self::at('18:00'));
        self::assertSame(0, $r->legalPauseMinutes);
        self::assertSame(30, $r->autoPauseMinutes); // 7:50 h work: the 10 minutes do not count, 30 minutes are deducted
        self::assertSame(440, $r->workMinutes);
    }

    public function testSwitchSplitsTheSites(): void
    {
        $r = DayCalculator::calculate([self::e('start', '07:00', self::A), self::e('switch', '10:00', self::B), self::e('end', '12:00')], self::at('18:00'));
        self::assertSame([self::A => 180, self::B => 120], $r->minutesPerSite);
        self::assertSame(self::B, $r->siteId);
    }

    public function testSmokingBreakEndsByItselfAfterFiveMinutes(): void
    {
        $events = [self::e('start', '07:00', self::A), self::e('pause', '09:00', null, true)];
        $running = DayCalculator::calculate($events, self::at('09:03'));
        self::assertSame(DayState::Pause, $running->state);
        self::assertEquals(self::at('09:05'), $running->smokingEndsAt);

        $later = DayCalculator::calculate($events, self::at('10:00'));
        self::assertSame(DayState::Working, $later->state);
        self::assertSame(175, $later->workMinutes);
        self::assertSame(5, $later->pauseMinutes);
        self::assertNull($later->smokingEndsAt);

        // ended earlier with "resume"
        $early = DayCalculator::calculate([...$events, self::e('resume', '09:02')], self::at('10:00'));
        self::assertSame(2, $early->pauseMinutes);
        self::assertSame(178, $early->workMinutes);
    }

    public function testForgottenEndCountsNothingMore(): void
    {
        $r = DayCalculator::calculate([self::e('start', '07:00', self::A)], self::at('07:00')->modify('+17 hours'));
        self::assertTrue($r->endMissing);
        self::assertSame(0, $r->workMinutes);
    }

    private static function at(string $hhmm): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-14 '.$hhmm, new \DateTimeZone('Europe/Berlin'));
    }

    private static function e(string $kind, string $hhmm, ?string $site = null, bool $smoking = false): ClockEvent
    {
        return new ClockEvent($kind.$hhmm, ClockEventKind::from($kind), self::at($hhmm), $site, $smoking);
    }
}
