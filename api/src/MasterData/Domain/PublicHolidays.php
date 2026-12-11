<?php

declare(strict_types=1);

namespace App\MasterData\Domain;

/**
 * Statutory public holidays in Bavaria, including Assumption Day (15 August), valid for all sites
 * (TempoVibe src/domain/zeit.ts feiertage). Names are German display texts, the apps translate them.
 */
final class PublicHolidays
{
    /** @var array<int, array<string, string>> */
    private static array $cache = [];

    /** @return array<string, string> Y-m-d => name, ordered by date */
    public static function ofYear(int $year): array
    {
        if ($year < 1900 || $year > 2200) {
            throw new \InvalidArgumentException('Year out of range.');
        }
        if (isset(self::$cache[$year])) {
            return self::$cache[$year];
        }

        $easter = self::easterSunday($year);
        $relative = static fn (int $days): string => $easter->modify(\sprintf('%+d days', $days))->format('Y-m-d');
        $holidays = [
            "$year-01-01" => 'Neujahr',
            "$year-01-06" => 'Heilige Drei Könige',
            $relative(-2) => 'Karfreitag',
            $relative(1) => 'Ostermontag',
            "$year-05-01" => 'Tag der Arbeit',
            $relative(39) => 'Christi Himmelfahrt',
            $relative(50) => 'Pfingstmontag',
            $relative(60) => 'Fronleichnam',
            "$year-08-15" => 'Mariä Himmelfahrt',
            "$year-10-03" => 'Tag der Deutschen Einheit',
            "$year-11-01" => 'Allerheiligen',
            "$year-12-25" => '1. Weihnachtstag',
            "$year-12-26" => '2. Weihnachtstag',
        ];
        ksort($holidays);

        return self::$cache[$year] = $holidays;
    }

    /** Name of the public holiday on the day, null on other days */
    public static function on(\DateTimeImmutable $day): ?string
    {
        return self::ofYear((int) $day->format('Y'))[$day->format('Y-m-d')] ?? null;
    }

    /** Monday to Friday and no public holiday */
    public static function isWorkingDay(\DateTimeImmutable $day): bool
    {
        return (int) $day->format('N') <= 5 && self::on($day) === null;
    }

    /** Working days between two days, both included */
    public static function workingDaysBetween(\DateTimeImmutable $from, \DateTimeImmutable $to): int
    {
        $count = 0;
        for ($day = $from->setTime(0, 0); $day <= $to; $day = $day->modify('+1 day')) {
            $count += self::isWorkingDay($day) ? 1 : 0;
        }

        return $count;
    }

    /** Easter Sunday (Gauss / Meeus), independent of the PHP calendar extension */
    private static function easterSunday(int $year): \DateTimeImmutable
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return new \DateTimeImmutable(\sprintf('%04d-%02d-%02d', $year, $month, $day));
    }
}
