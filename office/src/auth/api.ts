// Calls of the authentication API for the office (contract: docs/pwa/authentication.md, section 5; live in /api/docs).
// Same operations as the phone app. The credential is the HttpOnly cookie of the API; the app never sees it.

import type { components } from '../api/generated/schema';

type Schemas = components['schemas'];

export type Account = Schemas['AccountView'];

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
  | { code: 'unknown'; detail: string };

export type ApiResult<T> =
  | { kind: 'ok'; data: T }
  | { kind: 'rejected'; rejection: Rejection }
  /** Server not reachable (no network, timeout, 5xx) */
  | { kind: 'unreachable' };

const KNOWN_CODES = new Set<Rejection['code']>([
  'invalid_credentials', 'temporarily_locked', 'account_locked', 'one_time_password_expired',
  'registration_expired', 'password_policy_violated', 'device_signed_out', 'unauthenticated',
]);

async function call<T>(method: 'GET' | 'POST', path: string, body?: unknown): Promise<ApiResult<T>> {
  let response: Response;
  try {
    response = await fetch(`${baseUrl}${path}`, {
      method,
      credentials: baseUrl ? 'include' : 'same-origin',
      headers: { Accept: 'application/json', ...(method === 'POST' ? { 'Content-Type': 'application/json' } : {}) },
      body: method === 'POST' ? JSON.stringify(body ?? {}) : undefined,
      signal: AbortSignal.timeout(TIMEOUT_MS),
      cache: 'no-store',
    });
  } catch {
    return { kind: 'unreachable' };
  }
  if (response.status >= 500) return { kind: 'unreachable' };
  const json: unknown = response.status === 204 ? undefined : await response.json().catch(() => undefined);
  if (response.ok) return { kind: 'ok', data: json as T };

  const problem = (json ?? {}) as { code?: string; detail?: string };
  if (problem.code && KNOWN_CODES.has(problem.code as Rejection['code'])) return { kind: 'rejected', rejection: problem as Rejection };
  return { kind: 'rejected', rejection: { code: 'unknown', detail: problem.detail ?? `HTTP ${response.status}` } };
}

/** Short name of the computer for the device list */
function deviceLabel(): string {
  const ua = navigator.userAgent;
  return /Windows/.test(ua) ? 'Windows-PC (Büro)' : /Mac OS/.test(ua) ? 'Mac (Büro)' : 'Browser (Büro)';
}

export const authApi = {
  login: (username: string, password: string) =>
    call<Schemas['Login']>('POST', '/api/auth/login', { username, password, language: 'de', deviceLabel: deviceLabel() } satisfies Schemas['Login.LoginRequest']),
  me: () => call<Account>('GET', '/api/auth/me'),
  logout: () => call<undefined>('POST', '/api/auth/logout'),
};

const clockTime = (d: Date) => d.toLocaleTimeString('de', { hour: '2-digit', minute: '2-digit' });

/** Business rejection of the server as text for the user */
export function rejectionText(rejection: Rejection): { text: string; blocked?: boolean } {
  switch (rejection.code) {
    case 'invalid_credentials': {
      const n = rejection.remainingAttempts;
      return { text: `Benutzername oder Passwort stimmt nicht. Noch ${n} ${n === 1 ? 'Versuch' : 'Versuche'}, dann ist die Anmeldung für eine Weile gesperrt.` };
    }
    case 'temporarily_locked': return { text: `Zu viele falsche Versuche. Die Anmeldung ist gesperrt bis ${clockTime(new Date(rejection.lockedUntil))} Uhr.`, blocked: true };
    case 'account_locked': return { text: 'Dein Zugang ist gesperrt. Bitte wende dich an den Administrator.' };
    case 'one_time_password_expired': return { text: 'Das Einmal-Passwort ist abgelaufen. Bitte einen neuen Brief anfordern.' };
    default: return { text: 'Die Anmeldung hat nicht geklappt. Bitte später noch einmal versuchen.' };
  }
}

const ROLE_TEXT: Record<string, string> = {
  management: 'Geschäftsleitung', commercial_management: 'Kaufmännische Leitung', accounting: 'Buchhaltung',
  payroll: 'Personal / HR / Lohn', billing: 'Abrechnung', work_preparation: 'Arbeitsvorbereitung', purchasing: 'Einkauf',
  senior_site_manager: 'Oberbauleitung', site_manager: 'Bauleitung', site_foreman: 'Polier', foreman: 'Vorarbeiter',
  skilled_worker: 'Facharbeiter', helper: 'Helfer', admin: 'Administrator',
};
export const roleText = (role: string) => ROLE_TEXT[role] ?? role;
