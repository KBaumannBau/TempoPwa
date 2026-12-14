// Preview of a work day on the phone (TempoVibe zeit.ts, rechneTag). The same rules as the server
// (api/src/TimeTracking/Domain/DayCalculator.php); the server result counts, this one only shows the day at once,
// also with events that are still in the outbox.

export type ClockKind = 'start' | 'pause' | 'resume' | 'switch' | 'end';
export type DayState = 'off' | 'working' | 'pause' | 'finished';

export interface CalcEvent { id: string; kind: ClockKind; time: string; siteId?: string | null; smoking?: boolean }

export interface Pause { from: Date; to?: Date; minutes: number; smoking: boolean }

export interface DayPreview {
  state: DayState;
  start?: Date;
  end?: Date;
  workMinutes: number;
  pauseMinutes: number;
  pauses: Pause[];
  legalPauseMinutes: number;
  autoPauseMinutes: number;
  endMissing: boolean;
  smokingEndsAt?: Date;
  /** The running smoking break (its event), for "undo" */
  smokingBreak?: CalcEvent;
  siteId?: string;
}

export const SHIFT_MAX_HOURS = 16;
export const SMOKING_BREAK_MINUTES = 5;

const ms = (iso: string) => new Date(iso).getTime();

export function calculateDay(all: CalcEvent[], now: Date = new Date()): DayPreview {
  const sorted = [...all].sort((a, b) => ms(a.time) - ms(b.time));
  // a smoking break ends by itself after 5 minutes unless another event comes first
  const events: CalcEvent[] = [];
  sorted.forEach((e, i) => {
    events.push(e);
    if (e.kind !== 'pause' || !e.smoking) return;
    const end = ms(e.time) + SMOKING_BREAK_MINUTES * 60000;
    const next = sorted[i + 1];
    if ((!next || ms(next.time) > end) && end <= now.getTime()) events.push({ id: `${e.id}:end`, kind: 'resume', time: new Date(end).toISOString(), siteId: e.siteId, smoking: true });
  });

  let work = 0;
  let pauseTotal = 0;
  const pauses: Pause[] = [];
  let state: DayState = 'off';
  let mark: number | null = null;
  let pauseStart: CalcEvent | null = null;
  let siteId: string | undefined;
  const book = (until: number) => { if (mark !== null) work += Math.max(0, until - mark) / 60000; };
  const closePause = (at: CalcEvent) => {
    if (!pauseStart) return;
    const m = Math.max(0, ms(at.time) - ms(pauseStart.time)) / 60000;
    pauseTotal += m;
    pauses.push({ from: new Date(pauseStart.time), to: new Date(at.time), minutes: m, smoking: !!pauseStart.smoking });
    pauseStart = null;
  };

  for (const e of events) {
    const t = ms(e.time);
    if (e.siteId) siteId = e.siteId;
    if (e.kind === 'switch') {
      book(t);
      if (state === 'working') mark = t;
    } else if (e.kind === 'start' || e.kind === 'resume') {
      if (state === 'working') continue;
      closePause(e);
      mark = t;
      state = 'working';
    } else if (e.kind === 'pause') {
      if (state === 'off' || state === 'finished') continue;
      book(t);
      closePause(e);
      mark = null;
      pauseStart = e;
      state = 'pause';
    } else if (e.kind === 'end') {
      if (state === 'off') continue;
      book(t);
      closePause(e);
      mark = null;
      state = 'finished';
    }
  }

  const nowTs = now.getTime();
  const first = events[0];
  const endMissing = (state === 'working' || state === 'pause') && !!first && nowTs - ms(first.time) > SHIFT_MAX_HOURS * 3600000;
  let smokingEndsAt: Date | undefined;
  let smokingBreak: CalcEvent | undefined;
  if (!endMissing && state === 'working' && mark !== null && nowTs > mark) book(nowTs);
  const running = pauseStart as CalcEvent | null;
  if (!endMissing && state === 'pause' && running) {
    const m = Math.max(0, nowTs - ms(running.time)) / 60000;
    pauseTotal += m;
    pauses.push({ from: new Date(running.time), minutes: m, smoking: !!running.smoking });
    if (running.smoking) {
      smokingEndsAt = new Date(ms(running.time) + SMOKING_BREAK_MINUTES * 60000);
      smokingBreak = running;
    }
  }

  const legal = pauses.filter((p) => p.minutes >= 15).reduce((x, p) => x + p.minutes, 0);
  let auto = 0;
  if (state === 'finished') {
    if (work > 360 && legal < 30) auto = Math.min(30 - legal, work - 360);
    const rest = work - auto;
    const sofar = legal + auto;
    if (rest > 540 && sofar < 45) auto += Math.min(45 - sofar, rest - 540);
    auto = Math.round(auto);
  }
  work -= auto;
  pauseTotal += auto;

  const startEvent = events.find((e) => e.kind === 'start');
  const endEvent = [...events].reverse().find((e) => e.kind === 'end');
  return {
    state,
    start: startEvent ? new Date(startEvent.time) : undefined,
    end: state === 'finished' && endEvent ? new Date(endEvent.time) : undefined,
    workMinutes: Math.round(work),
    pauseMinutes: Math.round(pauseTotal),
    pauses,
    legalPauseMinutes: Math.round(legal),
    autoPauseMinutes: auto,
    endMissing,
    smokingEndsAt,
    smokingBreak,
    siteId,
  };
}
