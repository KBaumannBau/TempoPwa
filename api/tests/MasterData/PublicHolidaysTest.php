<?php

declare(strict_types=1);

namespace App\Tests\MasterData;

use App\MasterData\Domain\PublicHolidays;
use PHPUnit\Framework\TestCase;

final class PublicHolidaysTest extends TestCase
{
    public function testBavaria2026(): void
    {
        self::assertSame([
            '2026-01-01' => 'Neujahr',
            '2026-01-06' => 'Heilige Drei Könige',
            '2026-04-03' => 'Karfreitag',
            '2026-04-06' => 'Ostermontag',
            '2026-05-01' => 'Tag der Arbeit',
            '2026-05-14' => 'Christi Himmelfahrt',
            '2026-05-25' => 'Pfingstmontag',
            '2026-06-04' => 'Fronleichnam',
            '2026-08-15' => 'Mariä Himmelfahrt',
            '2026-10-03' => 'Tag der Deutschen Einheit',
            '2026-11-01' => 'Allerheiligen',
            '2026-12-25' => '1. Weihnachtstag',
            '2026-12-26' => '2. Weihnachtstag',
        ], PublicHolidays::ofYear(2026));
    }

    public function testEasterDependentDaysInOtherYears(): void
    {
        self::assertSame('Karfreitag', PublicHolidays::on(new \DateTimeImmutable('2027-03-26')));
        self::assertSame('Fronleichnam', PublicHolidays::on(new \DateTimeImmutable('2025-06-19')));
        self::assertNull(PublicHolidays::on(new \DateTimeImmutable('2026-12-24')), 'Christmas Eve is no public holiday');
    }

    public function testWorkingDays(): void
    {
        self::assertFalse(PublicHolidays::isWorkingDay(new \DateTimeImmutable('2026-12-25')));
        self::assertFalse(PublicHolidays::isWorkingDay(new \DateTimeImmutable('2026-12-12')), 'Saturday');
        self::assertTrue(PublicHolidays::isWorkingDay(new \DateTimeImmutable('2026-12-11')));
        // December 2026: 23 weekdays, minus 25 Dec (Fri); 26 Dec is a Saturday
        self::assertSame(22, PublicHolidays::workingDaysBetween(new \DateTimeImmutable('2026-12-01'), new \DateTimeImmutable('2026-12-31')));
    }
}
