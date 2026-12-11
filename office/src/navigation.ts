// Menu of the office app: one entry per page, shown only with the matching right from GET …/auth/me → permissions
// (docs/rights.md). Model: TempoVibe src/components/Pc.tsx (PC_NAV, pcStart), addresses in English (naming.md).
// The server checks every operation again; hiding a menu entry is only for clarity.

import type { Account } from './auth/api';

export type Permission =
  | 'office.use' | 'office.management' | 'office.admin' | 'office.site_foreman' | 'office.site_manager' | 'office.senior_site_manager'
  | 'payroll.hours' | 'staff.manage' | 'scheduling.view' | 'sites.manage' | 'costs.view' | 'subcontractors.view'
  | 'reports.site' | 'reports.person' | 'reports.subcontractors';

/** Headings in the menu; entries without a group (overview, approvals of the role) are at the top */
export type NavGroup = 'Lohn' | 'Personal' | 'Baustellen' | 'Auswertung';
export const NAV_GROUPS: NavGroup[] = ['Lohn', 'Personal', 'Baustellen', 'Auswertung'];

/** Kinds of open tasks that a menu entry counts (TempoVibe aufgaben.ts); filled once the task API exists */
export type TaskKind =
  | 'managementVacation' | 'approvalSiteForeman' | 'approvalSiteManager' | 'countersign' | 'disputes' | 'openRequests'
  | 'seniorSiteManagerDays' | 'takeOverHours' | 'schedulingNotices';

export interface NavItem {
  path: string;
  text: string;
  permission: Permission;
  group?: NavGroup;
  /** Not an own menu entry but a tab on the page of the main entry (rights still apply per address) */
  tabOf?: string;
  /** Text of the main entry as a tab, if it differs from the menu text */
  tabText?: string;
  counts?: TaskKind;
  /** Where the page is planned (docs/roadmap.md), shown until it is built */
  phase: string;
}

// TempoVibe address in the comment (docs/porting-status.md)
export const NAV: NavItem[] = [
  { path: '/management', text: 'Übersicht Geschäftsleitung', permission: 'office.management', counts: 'managementVacation', phase: 'Phase 6' }, // /pc/gl
  { path: '/admin', text: 'Benutzer und Rollen', tabText: 'Benutzer', permission: 'office.admin', phase: 'Phase 1 (tempo-6di.4)' }, // /pc/admin
  { path: '/admin/rights', text: 'Rechte je Rolle', permission: 'office.admin', tabOf: '/admin', phase: 'Phase 1 (tempo-6di.4)' }, // docs/rechte.md as a page
  { path: '/site-foreman', text: 'Übersicht', permission: 'office.site_foreman', phase: 'Phase 2' }, // /pc/polier
  { path: '/site-foreman/approval', text: 'Freigabe', permission: 'office.site_foreman', counts: 'approvalSiteForeman', phase: 'Phase 2 (tempo-pl6.4)' },
  { path: '/site-foreman/assignment', text: 'Einteilung', permission: 'office.site_foreman', phase: 'Phase 5' },
  { path: '/site-foreman/hours-for-others', text: 'Stunden für andere', permission: 'office.site_foreman', phase: 'Phase 2' },
  { path: '/site-manager', text: 'Übersicht', permission: 'office.site_manager', phase: 'Phase 2' }, // /pc/bl
  { path: '/site-manager/approval', text: 'Freigabe', permission: 'office.site_manager', counts: 'approvalSiteManager', phase: 'Phase 2' },
  { path: '/site-manager/countersign', text: 'Gegenzeichnen', permission: 'office.site_manager', counts: 'countersign', phase: 'Phase 2' },
  { path: '/site-manager/disputes', text: 'Widersprüche', permission: 'office.site_manager', counts: 'disputes', phase: 'Phase 2' },
  { path: '/site-manager/requests', text: 'Urlaub und Anträge', permission: 'office.site_manager', counts: 'openRequests', phase: 'Phase 4' },
  { path: '/senior-site-manager', text: 'Tage der Bauleiter', permission: 'office.senior_site_manager', counts: 'seniorSiteManagerDays', phase: 'Phase 2' }, // /pc/obl
  { path: '/payroll/hours', text: 'Stunden und Export', tabText: 'Stunden und Export', permission: 'payroll.hours', group: 'Lohn', counts: 'takeOverHours', phase: 'Phase 2' }, // /pc/stunden
  { path: '/payroll/night-hours', text: 'Nachtstunden', tabOf: '/payroll/hours', permission: 'payroll.hours', group: 'Lohn', phase: 'Phase 2' },
  { path: '/payroll/overtime-salaried', text: 'Mehrstunden Angestellte', permission: 'payroll.hours', group: 'Lohn', phase: 'Phase 4' }, // /pc/mehrstunden
  { path: '/staff', text: 'Mitarbeiter', permission: 'staff.manage', group: 'Personal', phase: 'Phase 1 (tempo-6di.5)' }, // /pc/mitarbeiter
  { path: '/staff/absences', text: 'Abwesenheiten', permission: 'staff.manage', group: 'Personal', phase: 'Phase 4' },
  { path: '/staff/company-holidays', text: 'Betriebsurlaub', tabOf: '/staff/absences', permission: 'staff.manage', group: 'Personal', phase: 'Phase 4' },
  { path: '/scheduling', text: 'Disposition', permission: 'scheduling.view', group: 'Baustellen', counts: 'schedulingNotices', phase: 'Phase 5' },
  { path: '/sites', text: 'Baustellen', tabText: 'Laufende Baustellen', permission: 'sites.manage', group: 'Baustellen', phase: 'Phase 1 (tempo-6di.6)' },
  { path: '/sites/archive', text: 'Archiv', tabOf: '/sites', permission: 'sites.manage', group: 'Baustellen', phase: 'Phase 1 (tempo-6di.6)' },
  { path: '/project-costs', text: 'Projektkosten', permission: 'costs.view', group: 'Baustellen', phase: 'Phase 6' },
  { path: '/subcontractors', text: 'Nachunternehmer', permission: 'subcontractors.view', group: 'Baustellen', phase: 'Phase 7' },
  { path: '/reports/site', text: 'je Baustelle', permission: 'reports.site', group: 'Auswertung', phase: 'Phase 6' },
  { path: '/reports/person', text: 'je Mitarbeiter', permission: 'reports.person', group: 'Auswertung', phase: 'Phase 6' },
  { path: '/reports/subcontractors', text: 'Helfer / Nachunternehmer', permission: 'reports.subcontractors', group: 'Auswertung', phase: 'Phase 7' },
];

export const can = (account: Account, permission: Permission): boolean => permission in account.permissions;

export const navFor = (account: Account): NavItem[] => NAV.filter((item) => can(account, item.permission));

/** Start page per role after the sign-in (TempoVibe pcStart); other office roles start at their first menu entry */
const START: Record<string, string> = {
  management: '/management', admin: '/admin', site_foreman: '/site-foreman', site_manager: '/site-manager',
  senior_site_manager: '/senior-site-manager', purchasing: '/subcontractors', payroll: '/payroll/hours',
};

export function startPath(account: Account): string {
  const items = navFor(account);
  const preferred = START[account.role];
  if (preferred && items.some((item) => item.path === preferred)) return preferred;
  return items.find((item) => !item.tabOf)?.path ?? '/no-pages';
}
