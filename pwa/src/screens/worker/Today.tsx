// Worker: clock (TempoVibe screens/ma/Stempeln.tsx, Heute; M1, M3, M4 of draft V2). Shows start, running time,
// pause or end of work, depending on the events of the day. Every tap goes into the outbox first (works without
// network) and to the server as soon as it is reachable (sync/clock.ts).
// Not yet: planned site and location check (assignment, Phase 5; tempo-8bp), "forgot to clock", messages,
// corrections and "check and send the day" (tempo-pl6.3).

import { useEffect, useMemo, useState } from 'react';
import { Link, useLocation, useNavigate } from 'react-router';
import { useSession } from '../../auth/session';
import { Button, Notice, Page, Spacer } from '../../components/Controls';
import { IconPause, IconPlay, IconSmoking, IconStop } from '../../components/Icons';
import { tx } from '../../i18n';
import { useOnline } from '../../offline/online';
import { calculateDay, SMOKING_BREAK_MINUTES, type ClockKind } from '../../sync/calc';
import { clock, dismissRejected, previewEvents, undoSmokingBreak, useClock, type ClockState, type SiteChoice } from '../../sync/clock';
import { clockTime, dateKey, dayLong, duration } from '../../sync/time';

/** So long after the tap the smoking break can be taken back (tapped by mistake) */
const UNDO_SECONDS = 10;
/** So long after the start a further tap does not end the smoking break yet (double tap) */
const SMOKING_LOCK_SECONDS = 2;

/** Ticks every second while `fast`, else every 20 seconds (running time) */
function useNow(fast: boolean) {
  const [now, setNow] = useState(() => new Date());
  useEffect(() => {
    const t = setInterval(() => setNow(new Date()), fast ? 1000 : 20000);
    return () => clearInterval(t);
  }, [fast]);
  return now;
}

const siteName = (s?: SiteChoice) => (s ? `${s.costCenter} ${s.street ?? ''}`.trim() : tx('ohne Baustelle'));
const siteLong = (s?: SiteChoice) => (s ? `${s.costCenter} - ${s.street ?? ''}${s.postalCodeCity ? `, ${s.postalCodeCity}` : ''}` : tx('ohne Baustelle'));

/** Texts of rejections from the server (code → German key) */
function rejectionText(code: string): string {
  switch (code) {
    case 'site_invalid': return tx('Diese Baustelle gibt es nicht mehr. Bitte wähle eine andere.');
    case 'site_required': return tx('Bitte wähle zuerst eine Baustelle.');
    case 'clock_event_in_future': return tx('Die Uhrzeit auf dem Handy stimmt nicht. Bitte stell die Uhr richtig.');
    default: return tx('Der Server hat den Eintrag nicht angenommen. Bitte sag deinem Polier Bescheid.');
  }
}

function SyncStatus({ s, online }: { s: ClockState; online: boolean }) {
  const waiting = s.pending.length;
  return (
    <div className="column-small" aria-live="polite">
      {(!online || s.unreachable) && waiting > 0 && (
        <span className="sync-line"><span className="dot orange" aria-hidden="true" />{tx('Kein Netz · wird nachgesendet')}</span>
      )}
      {online && !s.unreachable && waiting > 0 && <span className="sync-line"><span className="dot orange" aria-hidden="true" />{tx('Wird gesendet …')}</span>}
      {waiting === 0 && s.fetchedAt && <span className="sync-line"><span className="dot green" aria-hidden="true" />{tx('Alles gesendet')}</span>}
    </div>
  );
}

export function Today() {
  const { session } = useSession();
  const account = session.state === 'signed_in' ? session.account : null;
  return account ? <TodayFor personId={account.personId} firstName={account.firstName} /> : null;
}

function TodayFor({ personId, firstName }: { personId: string; firstName: string }) {
  const s = useClock(personId);
  const online = useOnline();
  const navigate = useNavigate();
  const location = useLocation();
  const chosen = (location.state as { siteId?: string } | null)?.siteId;
  const [fast, setFast] = useState(false);
  const now = useNow(fast);
  const events = useMemo(() => previewEvents(s), [s]);
  const day = calculateDay(events, now);
  useEffect(() => setFast(!!day.smokingEndsAt), [day.smokingEndsAt]);

  const sites = s.today?.sites ?? [];
  const site = sites.find((x) => x.id === (chosen ?? day.siteId ?? s.today?.lastSiteId ?? undefined));
  const located = s.today ? s.today.employmentType !== 'salaried' : true;
  const today = s.today?.today ?? dateKey(now);

  const tap = (kind: ClockKind, smoking = false) => {
    void clock(kind, { siteId: site?.id ?? null, smoking });
    if (chosen) navigate('.', { replace: true, state: null });
  };

  const notices = (
    <>
      {s.rejected.map((r) => (
        <Notice key={r.eventId} color="red" role="alert">
          {rejectionText(r.code)}{' '}
          <button type="button" className="link" onClick={() => void dismissRejected(r.eventId)}>{tx('Verstanden')}</button>
        </Notice>
      ))}
      {(s.today?.endMissingDates ?? []).map((d) => (
        <Notice key={d} color="orange" title={tx('{0}: Arbeitsende fehlt.', dayLong(d))}>{tx('Bitte sag deinem Polier Bescheid.')}</Notice>
      ))}
      {s.signedOut && <Notice color="red" role="alert">{tx('Es wurde von dir oder von der Lohnbuchhaltung abgemeldet. Von hier kann nichts mehr gesendet werden.')}</Notice>}
    </>
  );

  if (!s.today && s.pending.length === 0) {
    return (
      <Page title={tx('Stempeln')} menu="clock">
        {notices}
        <p className="text" role="status">{online ? tx('Einen Moment …') : tx('Kein Netz. Beim ersten Öffnen braucht die App einmal Internet.')}</p>
      </Page>
    );
  }

  if (day.state === 'off' || day.endMissing) {
    return (
      <Page title={tx('Stempeln')} menu="clock">
        <div className="headings">
          <span className="subtitle">{dayLong(today)}</span>
          <h1 className="h1 large">{tx('Guten Morgen, {0}', firstName)}</h1>
        </div>
        {notices}
        <section aria-label={tx('Baustelle')} className="card pad">
          <span className="bold small">{located ? (chosen ? tx('Gewählt') : tx('Zuletzt')) : tx('Angestellt · ohne Ortung')}</span>
          <span className="site-title">{siteLong(site)}</span>
          {site?.siteForeman && <span className="subtitle">{tx('Polier {0}', site.siteForeman)}</span>}
          <Link to="/worker/site" className="link">{tx('Andere Baustelle wählen')}</Link>
        </section>
        <Button color="green" size="huge" disabled={!site} onClick={() => tap('start')}><IconPlay /><span>{tx('Arbeitsbeginn')}</span></Button>
        {!site && <p className="text">{tx('Bitte wähle zuerst eine Baustelle.')}</p>}
        <Spacer />
        <SyncStatus s={s} online={online} />
      </Page>
    );
  }

  if (day.state === 'working' || day.state === 'pause') {
    const pause = day.state === 'pause';
    const current = day.pauses[day.pauses.length - 1];
    const smoking = pause && !!current?.smoking;
    const restSeconds = day.smokingEndsAt ? Math.max(0, Math.ceil((day.smokingEndsAt.getTime() - now.getTime()) / 1000)) : 0;
    const sinceSmoking = SMOKING_BREAK_MINUTES * 60 - restSeconds;
    const rest = `${Math.floor(restSeconds / 60)}:${String(restSeconds % 60).padStart(2, '0')}`;
    const pauseNeeded = day.workMinutes > 540 ? 45 : day.workMinutes > 330 ? 30 : 0;
    const pauseMissing = !pause && pauseNeeded > 0 && day.legalPauseMinutes < pauseNeeded;
    return (
      <Page title={smoking ? tx('Raucherpause') : pause ? tx('Pause') : tx('Arbeitszeit läuft')} menu="clock">
        {!online && <Notice color="orange" title={tx('Kein Netz.')}>{tx('Deine Zeiten sind auf dem Handy gespeichert und werden nachgesendet.')}</Notice>}
        {notices}
        <section aria-label={pause ? tx('Pause') : tx('Arbeitszeit')} className="card pad center clock-card">
          <span className={`bold ${pause ? 'warn' : 'ok'}`}>
            {smoking && day.smokingEndsAt ? tx('Raucherpause bis {0}', clockTime(day.smokingEndsAt))
              : pause && current ? tx('Pause seit {0}', clockTime(current.from))
                : tx('Arbeitszeit läuft seit {0}', day.start ? clockTime(day.start) : '')}
          </span>
          <span className="big-number" data-testid="running-time">{duration(pause ? current?.minutes ?? 0 : day.workMinutes)}</span>
          <span className="subtitle">{pause ? tx('gearbeitet {0}', duration(day.workMinutes)) : tx('Pausen bisher {0} Min.', day.pauseMinutes)}</span>
        </section>
        {smoking && <p className="text">{tx('Die Raucherpause ist keine Arbeitszeit. Unter 15 Minuten zählt sie nicht als gesetzliche Pause.')}</p>}
        {pauseMissing && <Notice color="orange" title={tx('Denk an deine Pause.')}>{tx('Ab 6 Stunden Arbeit sind 30 Minuten Pause Pflicht, ab 9 Stunden 45 Minuten. Fehlende Pause wird am Ende des Tages automatisch abgezogen.')}</Notice>}
        <section aria-label={tx('Baustelle')} className="card pad">
          <span className="site-title">{siteName(site)}</span>
          <Link to="/worker/site" className="link">{tx('Baustelle wechseln')}</Link>
        </section>
        <Spacer />
        {pause && !smoking && <Button color="green" size="huge" onClick={() => tap('resume')}><IconPlay /><span>{tx('Weiter arbeiten')}</span></Button>}
        {smoking && (
          <div className="column-small">
            <Button color="smoking" size="medium" disabled={sinceSmoking < SMOKING_LOCK_SECONDS} onClick={() => tap('resume')}><IconSmoking />{tx('Beenden · noch {0}', rest)}</Button>
            {sinceSmoking < UNDO_SECONDS && day.smokingBreak && (
              <button type="button" className="link center" onClick={() => void undoSmokingBreak(day.smokingBreak!.id)}>{tx('Rückgängig (aus Versehen getippt)')}</button>
            )}
          </div>
        )}
        {!pause && (
          <>
            <Button color="smoking" size="medium" onClick={() => tap('pause', true)}><IconSmoking />{tx('Raucherpause ({0} Min.)', SMOKING_BREAK_MINUTES)}</Button>
            <div className="two">
              <Button color="outline" onClick={() => tap('pause')}><IconPause size={24} />{tx('Pause')}</Button>
              <Button color="dark" onClick={() => tap('end')}><IconStop size={22} />{tx('Arbeitsende')}</Button>
            </div>
          </>
        )}
        <SyncStatus s={s} online={online} />
      </Page>
    );
  }

  // finished
  return (
    <Page title={tx('Feierabend')} menu="clock">
      {notices}
      <div className="headings">
        <span className="subtitle">{dayLong(s.today?.workDate ?? today)}</span>
        <h1 className="h1 large">{tx('Feierabend, {0}', firstName)}</h1>
      </div>
      <section aria-label={tx('Heute')} className="card pad">
        <span className="bold">{tx('{0} bis {1} · Pause {2} Min.', day.start ? clockTime(day.start) : '', day.end ? clockTime(day.end) : '', day.pauseMinutes)}</span>
        {day.autoPauseMinutes > 0 && <span className="subtitle warn">{tx('Davon {0} Min. automatisch abgezogen (gesetzliche Pause)', day.autoPauseMinutes)}</span>}
        <span className="subtitle">{tx('{0} gearbeitet', duration(day.workMinutes))}</span>
      </section>
      <Spacer />
      <SyncStatus s={s} online={online} />
    </Page>
  );
}
