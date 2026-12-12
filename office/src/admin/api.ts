// Calls of "Benutzer und Rollen" (/api/office/users, /api/office/rights, /api/office/technical-log; tag "Office Admin"). Texts of the codes are shared with the staff and site pages.
// Only for the right office.admin. Rejections carry a code (e.g. own_account), shown here as German text.

import type { components } from '../api/generated/schema';
import { call, unreachableText, type ApiResult } from '../auth/api';

type Schemas = components['schemas'];
export type User = Schemas['OfficeUser'];
export type NewUser = Schemas['OfficeUser.NewUserRequest'];
export type Letter = Schemas['OfficeUserLetter'];
export type RightsMatrix = Schemas['RightsMatrix'];
export type Scope = Schemas['RightsMatrix.RightChangeRequest']['scope'];
export type LogEntry = Schemas['TechnicalLogEntry'];

export const adminApi = {
  users: () => call<User[]>('GET', '/api/office/users'),
  create: (user: NewUser) => call<User>('POST', '/api/office/users', user),
  setRole: (id: string, role: string) => call<User>('POST', `/api/office/users/${id}/role`, { role } satisfies Schemas['OfficeUser.UserRoleRequest']),
  lock: (id: string) => call<User>('POST', `/api/office/users/${id}/lock`),
  unlock: (id: string) => call<User>('POST', `/api/office/users/${id}/unlock`),
  letter: (id: string) => call<Letter>('POST', `/api/office/users/${id}/letter`),
  resetSecondFactor: (id: string) => call<User>('POST', `/api/office/users/${id}/second-factor/reset`),
  rights: () => call<RightsMatrix>('GET', '/api/office/rights'),
  changeRight: (role: string, permission: string, scope: Scope) => call<RightsMatrix>('POST', '/api/office/rights', { role, permission, scope }),
  log: (limit = 200) => call<LogEntry[]>('GET', `/api/office/technical-log?limit=${limit}`),
};

const ADMIN_TEXT: Record<string, string> = {
  own_account: 'Das geht nicht mit dem eigenen Zugang: Du kannst dich nicht selbst sperren und dir die Rolle Administrator nicht selbst nehmen.',
  personnel_number_taken: 'Diese Personalnummer ist schon vergeben.',
  email_taken: 'Diese E-Mail-Adresse gehört schon zu einem anderen Benutzer.',
  account_locked: 'Der Zugang ist gesperrt. Erst entsperren, dann einen Brief erstellen.',
  admin_lockout: 'Die Rolle Administrator braucht diese Rechte, sonst kann niemand mehr Benutzer und Rechte verwalten.',
  unknown_role: 'Diese Rolle oder dieses Recht gibt es nicht.',
  user_not_found: 'Diesen Benutzer gibt es nicht mehr. Bitte die Seite neu laden.',
  vacation_out_of_range: 'Urlaubsanspruch bitte zwischen 20 und 40 Arbeitstagen.',
  weekly_hours_out_of_range: 'Wochenarbeitszeit bitte zwischen 1 und 48 Stunden.',
  working_time_too_early: 'Gruppe und Arbeitszeit gelten frühestens ab dem 1. des nächsten Monats (der laufende Monat ist schon in der Abrechnung).',
  child_birth_month_invalid: 'Bitte Geburtsmonat und -jahr als MM/JJJJ eintragen.',
  cost_center_taken: 'Diese Kostenstelle ist schon vergeben.',
  cost_center_archived: 'Diese Kostenstelle liegt im Archiv. Dort kannst du die Baustelle wiederherstellen.',
  cost_center_invalid: 'Kostenstelle: nur Ziffern, 3 bis 5 Stellen.',
  site_manager_required: 'Eine Baustelle braucht einen Bauleiter.',
  site_manager_invalid: 'Diese Person ist kein Bauleiter (Rolle unter „Benutzer und Rollen“).',
  site_foreman_invalid: 'Diese Person ist weder Polier noch Vorarbeiter.',
  site_not_found: 'Diese Baustelle gibt es nicht mehr. Bitte die Seite neu laden.',
};

/** Text for a failed admin call; null if the office session ended (the frame then shows the sign-in) */
export function failureText<T>(result: Exclude<ApiResult<T>, { kind: 'ok' }>): string | null {
  if (result.kind === 'unreachable') return unreachableText(result);
  const { rejection } = result;
  if (rejection.code === 'office_session_expired' || rejection.code === 'unauthenticated') return null;
  if (rejection.code === 'unknown') return ADMIN_TEXT[rejection.detail] ?? `Das hat nicht geklappt. Fehler-ID: ${result.requestId}`;
  return `Das hat nicht geklappt. Fehler-ID: ${result.requestId}`;
}
