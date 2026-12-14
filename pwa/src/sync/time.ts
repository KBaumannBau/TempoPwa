// Time helpers of the clock screens (TempoVibe src/domain/zeit.ts): German time, the phone shows local time.
import { tx } from '../i18n';

const WEEKDAY = [tx('Sonntag'), tx('Montag'), tx('Dienstag'), tx('Mittwoch'), tx('Donnerstag'), tx('Freitag'), tx('Samstag')];
const two = (n: number) => String(n).padStart(2, '0');

/** Local time as ISO 8601 with offset, without milliseconds: 2026-12-14T06:58:00+01:00 */
export function isoWithOffset(d: Date): string {
  const off = -d.getTimezoneOffset();
  const sign = off >= 0 ? '+' : '-';
  const a = Math.abs(off);
  return `${d.getFullYear()}-${two(d.getMonth() + 1)}-${two(d.getDate())}T${two(d.getHours())}:${two(d.getMinutes())}:${two(d.getSeconds())}${sign}${two(Math.floor(a / 60))}:${two(a % 60)}`;
}

export const dateKey = (d: Date) => `${d.getFullYear()}-${two(d.getMonth() + 1)}-${two(d.getDate())}`;

function fromKey(key: string): Date {
  const [y, m, d] = key.split('-').map(Number);
  return new Date(y ?? 2000, (m ?? 1) - 1, d ?? 1);
}

/** „Montag, 14.12.“ */
export function dayLong(key: string): string {
  const d = fromKey(key);
  return `${WEEKDAY[d.getDay()]}, ${two(d.getDate())}.${two(d.getMonth() + 1)}.`;
}

/** HH:MM in local time */
export const clockTime = (iso: string | Date) => {
  const d = typeof iso === 'string' ? new Date(iso) : iso;
  return `${two(d.getHours())}:${two(d.getMinutes())}`;
};

/** „7:45 h“ */
export function duration(minutes: number): string {
  const m = Math.max(0, Math.floor(minutes));
  return `${Math.floor(m / 60)}:${two(m % 60)} h`;
}

/** „7,8 h“ */
export const hours = (h: number) => `${(Math.round(h * 10) / 10).toFixed(1).replace('.', ',')} h`;

/** UUID v7 (time ordered), made on the phone: the final id of an event (docs/pwa/offline.md, 2.3) */
export function uuidv7(): string {
  const bytes = crypto.getRandomValues(new Uint8Array(16));
  const ms = Date.now();
  for (let i = 0; i < 6; i++) bytes[i] = Math.floor(ms / 2 ** (8 * (5 - i))) & 0xff;
  bytes[6] = (bytes[6]! & 0x0f) | 0x70;
  bytes[8] = (bytes[8]! & 0x3f) | 0x80;
  const hex = [...bytes].map((b) => b.toString(16).padStart(2, '0')).join('');
  return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
}
