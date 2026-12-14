// Übersicht of the site foreman and the site manager at the PC (TempoVibe screens/pc/Leitung.tsx, PcPolier, PcBl):
// the own active sites from the master data and the crew of today from the clock events. Hours, open days and the
// own day come with the hours chain (tempo-pl6.12) and are shown as "kommt mit Phase 2" until then.

import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { OfficePage } from '../../components/OfficePage';
import { hours, InfoButton, useToast } from '../../components/Controls';
import { overviewApi, type CrewMember, type Overview, type OverviewSite } from '../../overview/api';
import type { SitePerson } from '../../sites/api';
import { useAdminCall } from './Admin';

const LATER = 'kommt mit Phase 2';

const name = (p: SitePerson | null | undefined) => (p ? [p.firstName, p.lastName].filter(Boolean).join(' ') : '–');
const foremanText = (p: SitePerson | null | undefined) => (p ? `${name(p)}${p.role === 'foreman' ? ' (Vorarbeiter)' : ''}` : '–');
const dayText = (iso: string) => new Date(`${iso}T12:00:00`).toLocaleDateString('de-DE', { weekday: 'short', day: '2-digit', month: '2-digit', year: 'numeric' });

function useOverview(load: typeof overviewApi.siteForeman) {
  const [toast, show] = useToast();
  const run = useAdminCall(show);
  const [overview, setOverview] = useState<Overview | null>(null);
  useEffect(() => { void run(load()).then((o) => o && setOverview(o)); }, [run, load]);
  return { toast, overview };
}

/** Sites with responsible people and target (TempoVibe BaustellenTabelle); actual hours follow with the hours chain */
function SitesTable({ sites }: { sites: OverviewSite[] | null }) {
  return (
    <div className="ctable-wrap"><table className="ctable">
      <thead><tr><th>Baustelle</th><th>Bauleiter</th><th>Polier</th><th className="num">Ist</th><th className="num">Soll</th><th>Verbrauch</th><th className="num">disponiert</th><th>Vorschau</th></tr></thead>
      <tbody>
        {sites === null && <tr><td colSpan={8} className="quiet">Einen Moment …</td></tr>}
        {sites?.length === 0 && <tr><td colSpan={8} className="quiet">Dir ist zurzeit keine laufende Baustelle zugeordnet.</td></tr>}
        {sites?.map((s) => (
          <tr key={s.id}>
            <td className="short" title={[s.costCenter, s.street, s.postalCodeCity, s.description].filter(Boolean).join(' · ')}>{s.costCenter} {s.street ?? ''}</td>
            <td>{name(s.siteManager)}</td>
            <td>{foremanText(s.siteForeman)}</td>
            <td className="num quiet" title={LATER}>–</td>
            <td className="num">{s.plannedHours != null ? hours(s.plannedHours) : 'kein Soll'}</td>
            <td className="quiet" title={LATER}>–</td>
            <td className="num quiet" title="kommt mit der Disposition (Phase 5)">–</td>
            <td className="quiet" title={LATER}>–</td>
          </tr>
        ))}
      </tbody>
    </table></div>
  );
}

const clockTime = (iso: string | null) => (iso ? new Date(iso).toLocaleTimeString('de-DE', { hour: '2-digit', minute: '2-digit' }) : '–');
const workTime = (minutes: number) => `${Math.floor(minutes / 60)}:${String(minutes % 60).padStart(2, '0')} h`;

function CrewState({ member }: { member: CrewMember }) {
  if (member.endMissing) return <span className="pill red" title="Seit über 16 Stunden kein Arbeitsende">Ende fehlt</span>;
  if (member.state === 'working') return <span className="pill green">arbeitet</span>;
  if (member.state === 'pause') return <span className="pill orange">Pause</span>;
  return <span className="pill">Feierabend</span>;
}

/** Who clocked in today on the own sites (live from the phones; the site is the one of the last clock event) */
function CrewTable({ crew, sites }: { crew: CrewMember[] | null; sites: OverviewSite[] | null }) {
  const site = (id: string) => sites?.find((s) => s.id === id);
  return (
    <div className="ctable-wrap"><table className="ctable">
      <thead><tr><th>Mitarbeiter</th><th>Baustelle</th><th>Stand</th><th className="num">Beginn</th><th className="num">Ende</th><th className="num">gearbeitet</th></tr></thead>
      <tbody>
        {crew === null && <tr><td colSpan={6} className="quiet">Einen Moment …</td></tr>}
        {crew?.length === 0 && <tr><td colSpan={6} className="quiet">Heute hat auf deinen Baustellen noch niemand gestempelt.</td></tr>}
        {crew?.map((m) => {
          const s = site(m.siteId);
          return (
            <tr key={m.personId}>
              <td>{m.lastName}, {m.firstName}</td>
              <td className="short">{s ? `${s.costCenter} ${s.street ?? ''}` : '–'}</td>
              <td><CrewState member={m} /></td>
              <td className="num">{clockTime(m.start)}</td>
              <td className="num">{clockTime(m.end)}</td>
              <td className="num">{workTime(m.workMinutes)}</td>
            </tr>
          );
        })}
      </tbody>
    </table></div>
  );
}

function Later() {
  return <p className="quiet">Ist-Stunden, Verbrauch und Vorschau kommen mit Phase 2 (Stunden-Kette), „disponiert“ mit der Disposition (Phase 5).</p>;
}

export function SiteForemanOverview() {
  const { toast, overview } = useOverview(overviewApi.siteForeman);
  const sites = overview?.sites ?? null;
  const crew = overview?.crew ?? null;
  const onSite = crew?.filter((m) => m.state !== 'finished').length ?? 0;
  return (
    <OfficePage title="Übersicht" path={`Polier › Übersicht${overview ? ` · ${dayText(overview.today)}` : ''}`}
      bar={<>
        <span className="quiet">{sites?.length ?? 0} Baustellen · Kolonne heute {crew?.length ?? 0} Personen</span>
        <span className="push" />
        <InfoButton title="Erklärung Übersicht Polier">
          <span>Du siehst nur deine Baustellen und deine Kolonne. Keine Löhne einzelner Kollegen, keine Standortdaten.</span>
          <span>Angestellte (auch du) zählen nicht in die Baustellensumme. Die Ampel richtet sich nur nach dem Ist.</span>
        </InfoButton>
      </>}>
      {toast}
      <div className="office-grid">
        <Link to="/site-foreman/approval" className="kpi"><span className="label">Zu prüfen</span><span className="value">–</span><span className="small">Tage bei dir · {LATER}</span></Link>
        <div className="kpi"><span className="label">Kolonne heute</span><span className="value">{crew?.length ?? '–'}</span><span className="small">Personen auf {sites?.length ?? 0} Baustellen · {onSite} gerade da</span></div>
        <div className="kpi"><span className="label">Offene Rückfragen</span><span className="value">–</span><span className="small">Widersprüche gegen Korrekturen (entscheidet der Bauleiter) · {LATER}</span></div>
      </div>
      <section className="office-card"><h2>Kolonne heute</h2><CrewTable crew={crew} sites={sites} /><p className="quiet">Stand beim Öffnen der Seite. Der Mitarbeiter stempelt am Handy; ohne Netz kommen seine Stempelungen nach, sobald er wieder Netz hat.</p></section>
      <section className="office-card"><h2>Meine Baustellen</h2><SitesTable sites={sites} /><Later /></section>
    </OfficePage>
  );
}

export function SiteManagerOverview() {
  const { toast, overview } = useOverview(overviewApi.siteManager);
  const sites = overview?.sites ?? null;
  return (
    <OfficePage title="Übersicht" path={`Bauleiter › Übersicht${overview ? ` · Stand ${dayText(overview.today)}` : ''} · ${sites?.length ?? 0} Baustellen`}
      bar={<>
        <span className="quiet">{sites?.length ?? 0} Baustellen</span>
        <span className="push" />
        <InfoButton title="So läuft die Freigabe">
          <span>1 · Mitarbeiter sendet den Tag → 2 · Polier prüft und gibt frei (bei Baustellenwechsel jeder Polier für seine Baustelle) → 3 · Bauleiter gibt frei (du) → 4 · Lohnbuchhaltung übernimmt.</span>
          <span>Wer erfasst, gibt nicht frei: Tage, die der Polier für Leute ohne Handy erfasst oder nachgetragen hat, und die eigenen Tage der Poliere gibst du frei.</span>
          <span>Deine eigenen Stunden sendest du an die Oberbauleitung. Du gibst sie nicht selbst frei.</span>
          <span>Baustellen: Stunden seit Baubeginn. Ampel nur nach dem Ist.</span>
        </InfoButton>
      </>}>
      {toast}
      <section className="office-card"><h2>Meine Baustellen</h2><SitesTable sites={sites} /><Later /></section>
      <section className="office-card"><h2>Auf meinen Baustellen heute</h2><CrewTable crew={overview?.crew ?? null} sites={sites} /></section>
      <section className="office-card">
        <h2>Mein eigener Tag{overview ? `: ${dayText(overview.today)}` : ''}</h2>
        <p className="quiet">Stempeln und „Tag an die Oberbauleitung senden“ {LATER}.</p>
      </section>
    </OfficePage>
  );
}
