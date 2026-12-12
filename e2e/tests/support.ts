// Shared helpers of the click tests: fixed clock, sign-in on the phone and in the office, test users.
import { createHmac } from 'node:crypto';
import { expect, type Page } from '@playwright/test';

/** As in TempoVibe the clock of the browser stands on Wednesday, 25.11.2026 (the server keeps its own time). */
export const DAY = '2026-11-25';
export const at = (hhmm: string) => new Date(`${DAY}T${hhmm}:00+01:00`);

/** Test users of bin/console tempo:dev:seed-test-users (invented people from TempoVibe seed.ts), README "Testuser" */
export const USERS = {
  skilledWorker: '1001',
  siteForeman: '1002',
  siteManager: '1017',
  management: '1022',
  payroll: 'anna.weber@k-baumann.example',
} as const;
export const PASSWORD = 'baumann1';
/** Fixed TOTP secret of the dev test users (only dev/test, see tempo:dev:seed-test-users) */
const TOTP_SECRET = 'JBSWY3DPEHPK3PXP';

export async function startAt(page: Page, hhmm = '06:30') {
  await page.clock.setFixedTime(at(hhmm));
}

/** Phone: sign in with personnel number and password, then wait for the start page of the role */
export async function signInOnPhone(page: Page, username: string, password = PASSWORD) {
  await page.goto('/');
  await page.getByLabel('Benutzername').fill(username);
  await page.getByLabel('Passwort', { exact: true }).fill(password);
  await page.getByRole('button', { name: 'Anmelden' }).click();
}

/** Phone: "Mehr" → "Dieses Handy abmelden", so the next test starts signed out */
export async function signOutOnPhone(page: Page) {
  await page.getByRole('navigation', { name: 'Hauptmenü' }).getByRole('link', { name: 'Mehr' }).click();
  await page.getByRole('button', { name: 'Dieses Handy abmelden' }).click();
  await expect(page.getByLabel('Benutzername')).toBeVisible();
}

/** RFC 6238 code (SHA-1, 6 digits, 30 s) for a time step */
function totp(secret: string, step: number): string {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  let bits = '';
  for (const c of secret.replace(/=+$/, '')) bits += alphabet.indexOf(c).toString(2).padStart(5, '0');
  const key = Buffer.from(bits.match(/.{8}/g)!.map((b) => parseInt(b, 2)));
  const counter = Buffer.alloc(8);
  counter.writeBigUInt64BE(BigInt(step));
  const hmac = createHmac('sha1', key).update(counter).digest();
  const offset = hmac[hmac.length - 1]! & 0x0f;
  const value = (hmac.readUInt32BE(offset) & 0x7fffffff) % 1_000_000;
  return value.toString().padStart(6, '0');
}

/**
 * Office: e-mail, password, then the code of the second factor. A code works only once; the next step (the server
 * accepts one step around now) keeps a test apart from a sign-in by hand in the same 30 seconds.
 */
export async function signInToOffice(page: Page, email: string, password = PASSWORD) {
  await page.goto('/office/');
  await page.getByLabel('E-Mail').fill(email);
  await page.getByLabel('Passwort', { exact: true }).fill(password);
  await page.getByLabel('Passwort', { exact: true }).press('Enter');
  const code = page.getByLabel('Code aus der App');
  await expect(code).toBeVisible();
  await code.fill(totp(TOTP_SECRET, Math.floor(Date.now() / 30_000) + 1));
  await code.press('Enter');
}
