// Calls of the office authentication API (ADR 0005; live in /api/docs, tag "Office Authentication").
// Same account and password as on the phone (login with the e-mail address), then the second factor (code of an
// authenticator app), then an own short office session (cookie tempo_office): signing in here never signs out the phone. The credential is an HttpOnly cookie; the app never sees it.

import type { components } from '../api/generated/schema';
import { logFailedCall, newRequestId, REQUEST_ID_HEADER } from '../api/requestId';

type Schemas = components['schemas'];

export type Account = Schemas['AccountView'];
export type OfficeSession = Schemas['OfficeAuth.OfficeSessionView'];
export type SecondFactorSetup = Schemas['SecondFactorSetupView'];

const baseUrl = (import.meta.env.VITE_API_URL ?? '').replace(/\/+$/, '');
const TIMEOUT_MS = 8000;

/** Business rejection of the API (application/problem+json with a machine-readable code) */
export type Rejection =
  | { code: 'invalid_credentials'; remainingAttempts: number }
  | { code: 'temporarily_locked'; lockedUntil: string }
  | { code: 'account_locked' }
  | { code: 'one_time_password_expired' }
  | { code: 'registration_expired' }
  | { code: 'password_policy_violated'; detail: string }
  | { code: 'device_signed_out' }
  | { code: 'unauthenticated' }
  | { code: 'office_session_expired' }
  | { code: 'register_on_phone' }
  | { code: 'office_not_permitted' }
  | { code: 'invalid_code'; remainingAttempts: number }
  | { code: 'second_factor_expired' }
  | { code: 'unknown'; detail: string };

export type ApiResult<T> =
  | { kind: 'ok'; data: T }
  | { kind: 'rejected'; rejection: Rejection; requestId: string }
  /** Server not reachable (no network, timeout, 5xx) */
  | { kind: 'unreachable'; requestId: string; status?: number };

const KNOWN_CODES = new Set<Rejection['code']>([
  'invalid_credentials', 'temporarily_locked', 'account_locked', 'one_time_password_expired',
  'registration_expired', 'password_policy_violated', 'device_signed_out', 'unauthenticated',
  'office_session_expired', 'register_on_phone', 'office_not_permitted', 'invalid_code', 'second_factor_expired',
]);

export async function call<T>(method: 'GET' | 'POST', path: string, body?: unknown): Promise<ApiResult<T>> {
  const requestId = newRequestId();
  let response: Response;
  try {
    response = await fetch(`${baseUrl}${path}`, {
      method,
      credentials: baseUrl ? 'include' : 'same-origin',
      headers: { Accept: 'application/json', [REQUEST_ID_HEADER]: requestId, ...(method === 'POST' ? { 'Content-Type': 'application/json' } : {}) },
      body: method === 'POST' ? JSON.stringify(body ?? {}) : undefined,
      signal: AbortSignal.timeout(TIMEOUT_MS),
      cache: 'no-store',
    });
  } catch {
    logFailedCall(method, path, requestId);
    return { kind: 'unreachable', requestId };
  }
  if (response.status >= 500) {
    logFailedCall(method, path, requestId, response.status);
    return { kind: 'unreachable', requestId, status: response.status };
  }
  const json: unknown = response.status === 204 ? undefined : await response.json().catch(() => undefined);
  if (response.ok) return { kind: 'ok', data: json as T };

  const problem = (json ?? {}) as { code?: string; detail?: string };
  if (problem.code && KNOWN_CODES.has(problem.code as Rejection['code'])) return { kind: 'rejected', rejection: problem as Rejection, requestId };
  logFailedCall(method, path, requestId, response.status);
  return { kind: 'rejected', rejection: { code: 'unknown', detail: problem.detail ?? `HTTP ${response.status}` }, requestId };
}

export const authApi = {
  /** E-mail address (or personnel number) and password; next the second factor or the own password (letter) */
  login: (login: string, password: string) =>
    call<OfficeSession>('POST', '/api/office/auth/login', { login, password } satisfies Schemas['OfficeAuth.OfficeLoginRequest']),
  /** Code of the authenticator app or a recovery code; starts the office session */
  secondFactor: (code: string) =>
    call<OfficeSession>('POST', '/api/office/auth/second-factor', { code } satisfies Schemas['OfficeAuth.SecondFactorRequest']),
  /** After the one-time password from the letter: own password, then the second factor is set up */
  setPassword: (newPassword: string) =>
    call<OfficeSession>('POST', '/api/office/auth/password', { newPassword } satisfies Schemas['OfficeAuth.PasswordRequest']),
  me: () => call<OfficeSession>('GET', '/api/office/auth/me'),
  logout: () => call<undefined>('POST', '/api/office/auth/logout'),
};

const clockTime = (d: Date) => d.toLocaleTimeString('de', { hour: '2-digit', minute: '2-digit' });

/** Server not reachable or failed: text for the user, with the error id after a server error (docs/api/logging.md) */
export function unreachableText(result: { requestId: string; status?: number }, action = 'Bitte die Verbindung prüfen und gleich noch einmal versuchen.'): string {
  if (result.status === undefined) return `Der Server ist nicht erreichbar. ${action}`;
  return `Auf dem Server ist ein Fehler aufgetreten. Bitte gleich noch einmal versuchen. Wenn es wieder passiert, die Fehler-ID an die IT geben: ${result.requestId}`;
}

/** Business rejection of the server as text for the user; unexpected rejections carry the error id */
export function rejectionText(rejection: Rejection, requestId?: string): { text: string; blocked?: boolean } {
  switch (rejection.code) {
    case 'invalid_credentials': {
      const n = rejection.remainingAttempts;
      return { text: `E-Mail oder Passwort stimmt nicht. Noch ${n} ${n === 1 ? 'Versuch' : 'Versuche'}, dann ist die Anmeldung für eine Weile gesperrt.` };
    }
    case 'invalid_code': {
      const n = rejection.remainingAttempts;
      return { text: `Der Code stimmt nicht. Noch ${n} ${n === 1 ? 'Versuch' : 'Versuche'}, dann ist die Anmeldung für eine Weile gesperrt.` };
    }
    case 'second_factor_expired': return { text: 'Die Anmeldung hat zu lange gedauert. Bitte melde dich noch einmal an.' };
    case 'office_not_permitted': return { text: 'Das Office ist für deine Rolle nicht freigegeben. Bitte nutze die App auf dem Handy.' };
    case 'temporarily_locked': return { text: `Zu viele falsche Versuche. Die Anmeldung ist gesperrt bis ${clockTime(new Date(rejection.lockedUntil))} Uhr.`, blocked: true };
    case 'account_locked': return { text: 'Dein Zugang ist gesperrt. Bitte wende dich an den Administrator.' };
    case 'one_time_password_expired': return { text: 'Das Einmal-Passwort ist abgelaufen. Bitte einen neuen Brief anfordern.' };
    case 'register_on_phone': return { text: 'Mit dem Einmal-Passwort aus dem Brief geht deine erste Anmeldung nur in der App auf dem Handy. Dort legst du dein eigenes Passwort fest.' };
    case 'registration_expired': return { text: 'Die Anmeldung mit dem Brief ist abgelaufen. Bitte melde dich noch einmal mit dem Einmal-Passwort an.' };
    case 'password_policy_violated': return { text: rejection.detail };
    case 'office_session_expired': return { text: 'Du warst 30 Minuten nicht aktiv und wurdest abgemeldet. Bitte melde dich neu an.' };
    default: return { text: `Die Anmeldung hat nicht geklappt. Bitte später noch einmal versuchen.${requestId ? ` Fehler-ID: ${requestId}` : ''}` };
  }
}

const ROLE_TEXT: Record<string, string> = {
  management: 'Geschäftsleitung', commercial_management: 'Kaufmännische Leitung', accounting: 'Buchhaltung',
  payroll: 'Personal / HR / Lohn', billing: 'Abrechnung', work_preparation: 'Arbeitsvorbereitung', purchasing: 'Einkauf',
  senior_site_manager: 'Oberbauleitung', site_manager: 'Bauleitung', site_foreman: 'Polier', foreman: 'Vorarbeiter',
  skilled_worker: 'Facharbeiter', helper: 'Helfer', admin: 'Administrator',
};
export const roleText = (role: string) => ROLE_TEXT[role] ?? role;
