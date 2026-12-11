<?php

declare(strict_types=1);

namespace App\Authorization\Domain;

/**
 * Start values of the rights per role (TempoVibe src/domain/rechte.ts, decisions of 09.12.2026 in docs/rechte.md),
 * by the roles of the schema (tempo.role). The rights in force live in tempo.role_permission (editable by the admin);
 * the migration filled it with these values, docs/rights.md shows them, tests keep all three equal.
 *
 * TempoVibe has one role "Büro"; the schema splits it (proposal A, confirmed 11.12.2026):
 * payroll and commercial management get everything of "Büro", accounting, billing and work preparation the same
 * without payroll, staff data and reports per person.
 *
 * Roles are the roles of the person, not the demo's single role: a person with several roles gets the widest scope.
 * A foreman who is the responsible site foreman of an active site counts as site foreman (TempoVibe appRolle).
 */
final class DefaultRights implements RoleRights
{
    /** Order of the columns in docs/rights.md, with short headers */
    public const ROLES = [
        'management' => 'GL',
        'admin' => 'Admin',
        'payroll' => 'Lohn',
        'commercial_management' => 'Kfm. L.',
        'accounting' => 'Buchh.',
        'billing' => 'Abr.',
        'work_preparation' => 'AV',
        'senior_site_manager' => 'OBL',
        'purchasing' => 'Einkauf',
        'site_manager' => 'BL',
        'site_foreman' => 'Polier',
        'foreman' => 'VA',
        'skilled_worker' => 'FA',
        'helper' => 'Helfer',
        'subcontractor_worker' => 'NU',
    ];

    private const OFFICE_FULL = ['payroll', 'commercial_management'];
    private const OFFICE_FINANCE = ['accounting', 'billing', 'work_preparation'];
    private const OFFICE = [...self::OFFICE_FULL, ...self::OFFICE_FINANCE];
    private const LEADERSHIP = [...self::OFFICE, 'management', 'senior_site_manager', 'purchasing'];
    private const WORKERS = ['skilled_worker', 'helper', 'foreman'];

    /** @var array<string, array<string, Scope>>|null permission => role => scope */
    private static ?array $table = null;

    /** Start value for one role, null = not allowed */
    public static function of(string $role, Permission $permission): ?Scope
    {
        return self::table()[$permission->value][$role] ?? null;
    }

    public function scope(string $role, Permission $permission): ?Scope
    {
        return self::of($role, $permission);
    }

    /** @return array<string, array<string, Scope>> */
    private static function table(): array
    {
        return self::$table ??= self::build();
    }

    /** @return array<string, array<string, Scope>> */
    private static function build(): array
    {
        $all = static fn (string ...$roles): array => array_fill_keys($roles, Scope::All);

        $rights = [
            // Access to the apps
            Permission::OfficeUse->value => $all('management', 'admin', 'site_foreman', 'site_manager', 'senior_site_manager', 'purchasing', ...self::OFFICE),
            // Management and admin record no hours (decision 2, 09.12.2026)
            Permission::AppWorker->value => $all('site_foreman', 'site_manager', 'senior_site_manager', 'purchasing', 'subcontractor_worker', ...self::WORKERS, ...self::OFFICE),
            Permission::AppSiteForeman->value => $all('site_foreman'),
            Permission::AppSiteManager->value => $all('site_manager'),
            Permission::AppSubcontractor->value => $all('subcontractor_worker'),
            // Overviews of the roles in the office
            Permission::OfficeManagement->value => $all('management'),
            Permission::OfficeAdmin->value => $all('admin'),
            Permission::OfficeSiteForeman->value => $all('site_foreman'),
            Permission::OfficeSiteManager->value => $all('site_manager'),
            Permission::OfficeSeniorSiteManager->value => $all('senior_site_manager'),
            // Payroll and staff
            Permission::PayrollHours->value => $all('management', ...self::OFFICE_FULL),
            Permission::StaffManage->value => $all('management', ...self::OFFICE_FULL),
            Permission::StaffSickNoteDayOne->value => $all('senior_site_manager', 'management', 'admin'),
            // Sites and costs
            Permission::SitesManage->value => $all(...self::LEADERSHIP),
            Permission::CostsView->value => [...$all(...self::LEADERSHIP), 'site_manager' => Scope::OwnSites],
            Permission::CostsSupplements->value => $all('site_manager', 'management'),
            Permission::CostsBook->value => $all('management', 'purchasing', ...self::OFFICE),
            Permission::CostsBudget->value => $all('management', 'senior_site_manager', ...self::OFFICE),
            // Scheduling
            Permission::SchedulingView->value => $all('site_manager', ...self::LEADERSHIP),
            Permission::SchedulingAssign->value => [...$all('management', 'senior_site_manager'), 'site_manager' => Scope::OwnSites],
            // Subcontractors
            Permission::SubcontractorsView->value => $all(...self::LEADERSHIP),
            Permission::SubcontractorsEdit->value => $all('purchasing', 'management'),
            Permission::SubcontractorsRates->value => $all('purchasing', 'management'),
            // Reports
            Permission::ReportsSite->value => $all('site_manager', 'site_foreman', ...self::LEADERSHIP),
            Permission::ReportsPerson->value => $all('management', 'senior_site_manager', ...self::OFFICE_FULL),
            Permission::ReportsSubcontractors->value => $all('management', 'purchasing', ...self::OFFICE),
            Permission::ReportsPersonLink->value => $all('management', 'senior_site_manager', ...self::OFFICE_FULL),
        ];

        return $rights;
    }
}
