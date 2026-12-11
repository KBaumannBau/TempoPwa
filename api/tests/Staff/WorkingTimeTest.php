<?php

declare(strict_types=1);

namespace App\Tests\Staff;

use App\Staff\Domain\ChildBirthMonth;
use App\Staff\Domain\EmploymentType;
use App\Staff\Domain\VacationEntitlement;
use App\Staff\Domain\WorkingTime;
use PHPUnit\Framework\TestCase;

/** Rules of the staff master data (TempoVibe Personal.tsx). */
final class WorkingTimeTest extends TestCase
{
    public function testTariffForWageEarnersAndApprentices(): void
    {
        $time = WorkingTime::of(EmploymentType::WageEarner, null);
        self::assertSame([8.5, 7.0, null], [$time->targetMonThu, $time->targetFri, $time->weeklyHours]);
        self::assertSame(8.5, WorkingTime::of(EmploymentType::Apprentice, null)->targetMonThu);
    }

    public function testSalariedSpreadsTheWeekInQuarterHours(): void
    {
        $time = WorkingTime::of(EmploymentType::Salaried, null);
        self::assertSame([7.5, 8.0, 38.0], [$time->targetMonThu, $time->targetFri, $time->weeklyHours]);
        $time = WorkingTime::of(EmploymentType::Salaried, 40.0);
        self::assertSame([8.0, 8.0], [$time->targetMonThu, $time->targetFri]);
    }

    public function testPartTimeWageEarner(): void
    {
        $time = WorkingTime::of(EmploymentType::WageEarner, 30.0);
        self::assertSame(6.25, $time->targetMonThu);
        self::assertSame(5.0, $time->targetFri);
    }

    public function testLimits(): void
    {
        $this->expectExceptionMessage('weekly_hours_out_of_range');
        WorkingTime::of(EmploymentType::WageEarner, 49.0);
    }

    public function testEarliestChangeIsTheFirstOfTheNextMonth(): void
    {
        self::assertSame('2027-01-01', WorkingTime::earliestChange(new \DateTimeImmutable('2026-12-12'))->format('Y-m-d'));
        self::assertSame('2027-02-01', WorkingTime::earliestChange(new \DateTimeImmutable('2027-01-31'))->format('Y-m-d'));
    }

    public function testVacationAndChildren(): void
    {
        VacationEntitlement::assertValid(35);
        self::assertSame('2019-03-01', ChildBirthMonth::fromText('03/2019')->date());
        self::assertSame('03/2019', ChildBirthMonth::fromDate('2019-03-01')->text());
        $this->expectExceptionMessage('vacation_out_of_range');
        VacationEntitlement::assertValid(19);
    }
}
