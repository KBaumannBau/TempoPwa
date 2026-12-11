<?php

declare(strict_types=1);

namespace App\Authorization\Domain;

/**
 * Everything a role may or may not do (TempoVibe src/domain/rechte.ts, RECHTE; keys in English, docs/rights.md).
 * Who has which permission: RoleRights (tempo.role_permission), start values in DefaultRights.
 */
enum Permission: string
{
    // Access to the apps
    case OfficeUse = 'office.use';
    case AppWorker = 'app.worker';
    case AppSiteForeman = 'app.site_foreman';
    case AppSiteManager = 'app.site_manager';
    case AppSubcontractor = 'app.subcontractor';
    // Overviews of the roles in the office
    case OfficeManagement = 'office.management';
    case OfficeAdmin = 'office.admin';
    case OfficeSiteForeman = 'office.site_foreman';
    case OfficeSiteManager = 'office.site_manager';
    case OfficeSeniorSiteManager = 'office.senior_site_manager';
    // Payroll and staff
    case PayrollHours = 'payroll.hours';
    case StaffManage = 'staff.manage';
    case StaffSickNoteDayOne = 'staff.sick_note_day_one';
    // Sites and costs
    case SitesManage = 'sites.manage';
    case CostsView = 'costs.view';
    case CostsSupplements = 'costs.supplements';
    case CostsBook = 'costs.book';
    case CostsBudget = 'costs.budget';
    // Scheduling
    case SchedulingView = 'scheduling.view';
    case SchedulingAssign = 'scheduling.assign';
    // Subcontractors
    case SubcontractorsView = 'subcontractors.view';
    case SubcontractorsEdit = 'subcontractors.edit';
    case SubcontractorsRates = 'subcontractors.rates';
    // Reports
    case ReportsSite = 'reports.site';
    case ReportsPerson = 'reports.person';
    case ReportsSubcontractors = 'reports.subcontractors';
    case ReportsPersonLink = 'reports.person_link';

    /** Text of the rights table (German, as in TempoVibe docs/rechte.md) */
    public function label(): string
    {
        return match ($this) {
            self::OfficeUse => 'PC-Oberfläche (Office) benutzen',
            self::AppWorker => 'Mitarbeiter-App: eigene Stunden stempeln, Anträge, Konto (/ma/…)',
            self::AppSiteForeman => 'Polier-App (Handy) benutzen',
            self::AppSiteManager => 'Bauleitungs-App (Handy) benutzen',
            self::AppSubcontractor => 'NU-App benutzen',
            self::OfficeManagement => 'Übersicht Geschäftsleitung (Urlaub zweite Stufe)',
            self::OfficeAdmin => 'Benutzer und Rollen verwalten',
            self::OfficeSiteForeman => 'Polier am PC: Übersicht, Freigabe, Einteilung, Stunden für andere',
            self::OfficeSiteManager => 'Bauleitung am PC: Übersicht, Freigabe, Gegenzeichnen, Widersprüche, Anträge',
            self::OfficeSeniorSiteManager => 'Tage der Bauleiter freigeben',
            self::PayrollHours => 'Stunden übernehmen, Export ZEITERF.DAT, Nachtstunden, Mehrstunden',
            self::StaffManage => 'Mitarbeiter-Stammdaten, Abwesenheiten, Betriebsurlaub',
            self::StaffSickNoteDayOne => '„Krankschreibung ab dem 1. Tag“ je Person ändern',
            self::SitesManage => 'Laufende Baustellen und Archiv',
            self::CostsView => 'Projektkosten sehen',
            self::CostsSupplements => 'Nachträge erfassen',
            self::CostsBook => 'Rechnungen buchen',
            self::CostsBudget => 'Soll (Kalkulation) ändern',
            self::SchedulingView => 'Disposition sehen',
            self::SchedulingAssign => 'Disposition: einteilen, Termine, Änderungen senden',
            self::SubcontractorsView => 'Nachunternehmer und ihre Unterlagen sehen',
            self::SubcontractorsEdit => 'Nachunternehmer anlegen und Unterlagen pflegen',
            self::SubcontractorsRates => 'Stundensätze der Nachunternehmer sehen',
            self::ReportsSite => 'Auswertung je Baustelle',
            self::ReportsPerson => 'Auswertung je Mitarbeiter',
            self::ReportsSubcontractors => 'Auswertung Helfer und Nachunternehmer',
            self::ReportsPersonLink => 'In der Baustellen-Auswertung auf eine Person klicken (zur Auswertung je Mitarbeiter)',
        };
    }
}
