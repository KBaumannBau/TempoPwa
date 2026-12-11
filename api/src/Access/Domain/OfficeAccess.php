<?php

declare(strict_types=1);

namespace App\Access\Domain;

/**
 * Which roles may use the office (TempoVibe src/domain/rechte.ts, right "pc.nutzen": gl, admin, polier, bauleitung,
 * oberbauleitung, einkauf, buero; buero covers the office roles of the schema). Field workers only use the phone.
 */
final class OfficeAccess
{
    public const ROLES = [
        'management', 'commercial_management', 'accounting', 'payroll', 'billing', 'work_preparation', 'purchasing',
        'senior_site_manager', 'site_manager', 'site_foreman', 'admin',
    ];

    /** @param list<string> $roles current roles of the person */
    public static function allows(array $roles): bool
    {
        return array_intersect($roles, self::ROLES) !== [];
    }
}
