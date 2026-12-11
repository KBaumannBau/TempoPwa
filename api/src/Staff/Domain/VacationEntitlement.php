<?php

declare(strict_types=1);

namespace App\Staff\Domain;

/** Vacation days per year (working days); severe disability: 35 (TempoVibe: 20 to 40). */
final class VacationEntitlement
{
    public const MIN = 20;
    public const MAX = 40;
    public const DEFAULT = 30;

    public static function assertValid(int $days): void
    {
        if ($days < self::MIN || $days > self::MAX) {
            throw new \InvalidArgumentException('vacation_out_of_range');
        }
    }
}
