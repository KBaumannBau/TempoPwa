<?php

declare(strict_types=1);

namespace App\Authorization\Domain;

/**
 * Which permission a business operation needs, one of them is enough (TempoVibe src/domain/schutz.ts, AKTION_RECHT).
 * Operations without an entry concern only the own person or are business logic (four-eyes rule in the approval).
 * Every operation of the API names its action here and is checked by PermissionVoter ("action:<name>").
 */
final class ActionPermissions
{
    /** @var array<string, list<Permission>> */
    public const ACTIONS = [
        // Own hours (worker app; management and admin record no hours)
        'clock' => [Permission::AppWorker],
        'undoSmokingBreak' => [Permission::AppWorker],
        'submitDay' => [Permission::AppWorker],
        'submitRequest' => [Permission::AppWorker],
        // Site foreman
        'approveDayAsSiteForeman' => [Permission::AppSiteForeman],
        'decideAllowance' => [Permission::AppSiteForeman],
        'correctTime' => [Permission::AppSiteForeman],
        'recordTimesForOthers' => [Permission::AppSiteForeman],
        'confirmWithPin' => [Permission::AppSiteForeman],
        'saveHelperHours' => [Permission::AppSiteForeman],
        'reportOutage' => [Permission::AppSiteForeman],
        'decideNoResponse' => [Permission::AppSiteForeman],
        'decideSuggestion' => [Permission::AppSiteForeman, Permission::AppSiteManager],
        // Site manager
        'approveDayAsSiteManager' => [Permission::AppSiteManager],
        'returnToSiteForeman' => [Permission::AppSiteManager],
        'countersign' => [Permission::AppSiteManager],
        'decideObjection' => [Permission::AppSiteManager],
        // Senior site manager and management
        'approveDayAsSeniorSiteManager' => [Permission::OfficeSeniorSiteManager],
        'decideRequest' => [Permission::OfficeSeniorSiteManager],
        'decideRequestAsManagement' => [Permission::OfficeManagement],
        'setSeniorSiteManager' => [Permission::OfficeManagement],
        'setStandIn' => [Permission::OfficeManagement],
        // Admin and staff
        'viewUsers' => [Permission::OfficeAdmin],
        'setUserRole' => [Permission::OfficeAdmin],
        'resetSecondFactor' => [Permission::OfficeAdmin],
        'changeRights' => [Permission::OfficeAdmin],
        'viewTechnicalLog' => [Permission::OfficeAdmin],
        'createPerson' => [Permission::OfficeAdmin, Permission::StaffManage],
        'changePerson' => [Permission::StaffManage],
        'changeSickNoteDayOne' => [Permission::StaffManage, Permission::StaffSickNoteDayOne],
        'issueLetter' => [Permission::OfficeAdmin, Permission::StaffManage],
        'setAccess' => [Permission::OfficeAdmin, Permission::StaffManage, Permission::SubcontractorsEdit],
        'recordAbsence' => [Permission::StaffManage],
        'removeAbsence' => [Permission::StaffManage],
        'setCompanyHoliday' => [Permission::StaffManage],
        'cancelCompanyHoliday' => [Permission::StaffManage],
        'markEvidenceSeen' => [Permission::StaffManage],
        'remindEvidence' => [Permission::StaffManage],
        // Payroll
        'takeOverDays' => [Permission::PayrollHours],
        'createExport' => [Permission::PayrollHours],
        'withdrawExport' => [Permission::PayrollHours],
        'markNightMailSent' => [Permission::PayrollHours],
        'bookExtraHours' => [Permission::PayrollHours],
        // Sites and costs
        'createSite' => [Permission::SitesManage],
        'changeSite' => [Permission::SitesManage],
        'archiveSite' => [Permission::SitesManage],
        'setCostMonth' => [Permission::CostsBook],
        'bookInvoice' => [Permission::CostsBook],
        'setAverageWage' => [Permission::CostsBook],
        'setOriginalBudget' => [Permission::CostsBudget],
        'createSupplement' => [Permission::CostsSupplements],
        // Scheduling (site manager only on own sites)
        'assign' => [Permission::SchedulingAssign],
        'setAssignments' => [Permission::SchedulingAssign],
        'assignEquipment' => [Permission::SchedulingAssign],
        'saveAppointment' => [Permission::SchedulingAssign],
        'deleteAppointment' => [Permission::SchedulingAssign],
        'sendSchedule' => [Permission::SchedulingAssign],
        // Subcontractors
        'createSubcontractor' => [Permission::SubcontractorsEdit],
        'setSubcontractorDocument' => [Permission::SubcontractorsEdit],
        'createSubcontractorPerson' => [Permission::SubcontractorsEdit],
        'remindMinimumWage' => [Permission::SubcontractorsEdit],
        'setHourlyRate' => [Permission::SubcontractorsEdit],
    ];

    /** @return list<Permission>|null null = unknown action */
    public static function for(string $action): ?array
    {
        return self::ACTIONS[$action] ?? null;
    }
}
