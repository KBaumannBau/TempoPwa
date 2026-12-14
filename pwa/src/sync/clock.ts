// Clocking with outbox (docs/pwa/offline.md, sections 4 and 8): a tap becomes an event with its final id, goes into
// the outbox at once and is sent in order as soon as the server is reachable. The read model (GET /api/mobile/today)
// is kept for offline use; the screen shows server events plus the outbox as a preview.
//
// Sync runs on start, after every tap, when the network comes back, when the app comes to the foreground and every
// two minutes. Only one sync at a time (Web Locks, also across tabs). 2xx = confirmed (also a repeat with the same id),
// 409/422 = rejected (kept and shown, not repeated), anything else = try again later.

import { useEffect, useSyncExternalStore } from 'react';
import type { components } from '../api/generated/schema';
import { logFailedCall, newRequestId, REQUEST_ID_HEADER } from '../api/requestId';
import { setOutboxCheck } from '../offline/idle';
import type { CalcEvent, ClockKind } from './calc';
import { all, clear, del, get, OUTBOX, put, READ_MODEL, REJECTED } from './db';
import { isoWithOffset, uuidv7 } from './time';

type Schemas = components['schemas'];
export type Today = Schemas['Today'];
export type SiteChoice = Schemas['SiteChoiceView'];

/** An entry of the outbox: the operation and what the preview needs */
export interface OutboxEntry {
  eventId: string;
  personId: string;
  /** Order of sending */
  seq: number;
  path: string;
  body: Record<string, unknown>;
  /** For the preview: a clock event, or the id of the smoking break that is taken back */
  event?: CalcEvent;
  undoes?: string;
}

export interface RejectedEntry extends OutboxEntry { code: string }

export interface ClockState {
  personId: string | null;
  today: Today | null;
  /** When the read model was fetched from the server */
  fetchedAt: string | null;
  pending: OutboxEntry[];
  rejected: RejectedEntry[];
  /** Server not reachable at the last try */
  unreachable: boolean;
  /** The device is not signed in at the server any more */
  signedOut: boolean;
}

const baseUrl = (import.meta.env.VITE_API_URL ?? '').replace(/\/+$/, '');
const TIMEOUT_MS = 8000;
const PERIOD_MS = 120000;

let state: ClockState = { personId: null, today: null, fetchedAt: null, pending: [], rejected: [], unreachable: false, signedOut: false };
const listeners = new Set<() => void>();
const set = (next: Partial<ClockState>) => { state = { ...state, ...next }; listeners.forEach((l) => l()); };
setOutboxCheck(() => state.pending.length === 0);

type Answer<T> = { kind: 'ok'; data: T } | { kind: 'rejected'; status: number; code: string } | { kind: 'unreachable' };

async function request<T>(method: 'GET' | 'POST', path: string, body?: unknown): Promise<Answer<T>> {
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
    return { kind: 'unreachable' };
  }
  if (response.ok) return { kind: 'ok', data: (await response.json().catch(() => undefined)) as T };
  logFailedCall(method, path, requestId, response.status);
  if (response.status >= 500 || response.status === 0) return { kind: 'unreachable' };
  const problem = (await response.json().catch(() => ({}))) as { code?: string };
  return { kind: 'rejected', status: response.status, code: problem.code ?? `http_${response.status}` };
}

const mine = <T extends { personId: string }>(items: T[], personId: string) => items.filter((e) => e.personId === personId).sort((a, b) => (a as unknown as OutboxEntry).seq - (b as unknown as OutboxEntry).seq);

/** Loads the outbox and the read model of the person from the phone, then syncs */
export async function startClock(personId: string) {
  if (state.personId !== personId) {
    const [pending, rejected, today] = await Promise.all([all<OutboxEntry>(OUTBOX), all<RejectedEntry>(REJECTED), get<{ today: Today; fetchedAt: string }>(READ_MODEL, personId)]);
    set({ personId, pending: mine(pending, personId), rejected: mine(rejected, personId), today: today?.today ?? null, fetchedAt: today?.fetchedAt ?? null, signedOut: false });
  }
  void sync();
}

let running: Promise<void> | null = null;

/** Sends the outbox in order and fetches the read model; one sync at a time */
export function sync(): Promise<void> {
  if (!running) {
    const once: Promise<void> = navigator.locks
      ? (navigator.locks.request('tempo-sync', () => syncOnce()) as Promise<unknown>).then(() => undefined)
      : syncOnce();
    running = once.finally(() => { running = null; });
  }
  return running;
}

async function syncOnce() {
  const personId = state.personId;
  if (!personId) return;
  const pending = mine(await all<OutboxEntry>(OUTBOX), personId);
  for (const entry of pending) {
    const answer = await request('POST', entry.path, entry.body);
    if (answer.kind === 'unreachable') { set({ unreachable: true }); return; }
    if (answer.kind === 'rejected' && answer.status === 401) { set({ signedOut: true }); return; }
    await del(OUTBOX, entry.eventId);
    if (answer.kind === 'rejected') {
      const rejected: RejectedEntry = { ...entry, code: answer.code };
      await put(REJECTED, rejected);
      set({ rejected: [...state.rejected, rejected] });
    }
    set({ pending: state.pending.filter((e) => e.eventId !== entry.eventId) });
  }
  const today = await request<Today>('GET', '/api/mobile/today');
  if (today.kind === 'unreachable') { set({ unreachable: true }); return; }
  if (today.kind === 'rejected') { if (today.status === 401) set({ signedOut: true }); return; }
  const fetchedAt = new Date().toISOString();
  await put(READ_MODEL, { today: today.data, fetchedAt }, personId);
  // taps made while the read model was on its way stay in the preview
  set({ today: today.data, fetchedAt, unreachable: false, signedOut: false, pending: mine(await all<OutboxEntry>(OUTBOX), personId) });
}

async function enqueue(entry: Omit<OutboxEntry, 'personId' | 'seq'>) {
  const personId = state.personId;
  if (!personId) return;
  const full: OutboxEntry = { ...entry, personId, seq: Date.now() + Math.random() };
  await put(OUTBOX, full);
  set({ pending: [...state.pending, full] });
  void sync();
}

/** A tap: start, pause (smoking), resume, switch, end */
export function clock(kind: ClockKind, options: { siteId?: string | null; smoking?: boolean } = {}) {
  const eventId = uuidv7();
  const time = isoWithOffset(new Date());
  const body = { eventId, kind, clientTime: time, siteId: options.siteId ?? null, smoking: !!options.smoking };
  return enqueue({ eventId, path: '/api/mobile/clock-events', body, event: { id: eventId, kind, time, siteId: options.siteId ?? null, smoking: !!options.smoking } });
}

/** Takes back a smoking break tapped by mistake */
export function undoSmokingBreak(smokingBreakId: string) {
  const eventId = uuidv7();
  return enqueue({ eventId, path: `/api/mobile/clock-events/${smokingBreakId}/undo`, body: { eventId }, undoes: smokingBreakId });
}

/** The person has seen a rejected entry */
export async function dismissRejected(eventId: string) {
  await del(REJECTED, eventId);
  set({ rejected: state.rejected.filter((e) => e.eventId !== eventId) });
}

/** Signing out of the phone deletes the read model and the outbox (offline.md, section 6) */
export async function clearClock() {
  await Promise.all([clear(OUTBOX), clear(REJECTED), clear(READ_MODEL)]);
  set({ personId: null, today: null, fetchedAt: null, pending: [], rejected: [] });
}

/** Events of the server plus the outbox, for the preview */
export function previewEvents(s: ClockState): CalcEvent[] {
  const server: CalcEvent[] = (s.today?.events ?? []).map((e) => ({ id: e.id, kind: e.kind as ClockKind, time: e.clientTime, siteId: e.siteId, smoking: e.smoking }));
  const known = new Set(server.map((e) => e.id));
  const undone = new Set(s.pending.flatMap((e) => (e.undoes ? [e.undoes] : [])));
  return [...server, ...s.pending.flatMap((e) => (e.event && !known.has(e.event.id) ? [e.event] : []))].filter((e) => !undone.has(e.id));
}

function subscribe(listener: () => void) {
  listeners.add(listener);
  return () => { listeners.delete(listener); };
}

/** State of clocking for the screens; starts the sync triggers while a screen uses it */
export function useClock(personId: string): ClockState {
  useEffect(() => {
    void startClock(personId);
    const again = () => { void sync(); };
    const visible = () => { if (document.visibilityState === 'visible') again(); };
    window.addEventListener('online', again);
    document.addEventListener('visibilitychange', visible);
    const timer = setInterval(again, PERIOD_MS);
    return () => {
      window.removeEventListener('online', again);
      document.removeEventListener('visibilitychange', visible);
      clearInterval(timer);
    };
  }, [personId]);
  return useSyncExternalStore(subscribe, () => state);
}
