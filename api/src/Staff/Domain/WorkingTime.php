<?php

declare(strict_types=1);

namespace App\Staff\Domain;

/**
 * Target hours per day from the group and the weekly hours (TempoVibe Personal.tsx, speichern):
 * - wage earners and apprentices by tariff (BRTV summer): Mon–Thu 8.5 h, Fri 7 h; winter comes with the time rules
 * - salaried or part time: weekly hours from the contract, spread over Mon–Thu and Fri in quarter hours
 */
final readonly class WorkingTime
{
    public const MAX_WEEKLY_HOURS = 48.0;
    public const SALARIED_DEFAULT_WEEKLY_HOURS = 38.0;
    private const TARIFF_WEEKLY_HOURS = 41.0;

    private function __construct(
        public EmploymentType $employmentType,
        public float $targetMonThu,
        public float $targetFri,
        /** null = by tariff */
        public ?float $weeklyHours,
    ) {
    }

    /** @throws \InvalidArgumentException weekly hours outside 1–48, or missing for salaried */
    public static function of(EmploymentType $type, ?float $weeklyHours): self
    {
        if ($type === EmploymentType::Salaried) {
            $weeklyHours ??= self::SALARIED_DEFAULT_WEEKLY_HOURS;
        }
        if ($weeklyHours === null) {
            return new self($type, 8.5, 7.0, null);
        }
        if ($weeklyHours < 1 || $weeklyHours > self::MAX_WEEKLY_HOURS) {
            throw new \InvalidArgumentException('weekly_hours_out_of_range');
        }
        if ($type === EmploymentType::Salaried) {
            $day = self::quarter($weeklyHours / 5);
        } else {
            $day = self::quarter($weeklyHours / self::TARIFF_WEEKLY_HOURS * 8.5);
        }

        return new self($type, $day, self::quarter($weeklyHours - $day * 4), $weeklyHours);
    }

    /**
     * Group and working time change at the earliest on the 1st of the next month: the current month is already in
     * payroll (TempoVibe stichtag).
     */
    public static function earliestChange(\DateTimeImmutable $today): \DateTimeImmutable
    {
        return $today->modify('first day of next month')->setTime(0, 0);
    }

    private static function quarter(float $hours): float
    {
        return max(0.0, round($hours * 4) / 4);
    }
}
