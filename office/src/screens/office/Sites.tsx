// Baustellen (TempoVibe screens/pc/Baustellen.tsx, PcBaustellen, Anlegen, PcArchiv): the active cost centers with
// site manager and responsible site foreman, create, archive with "undo", and the archive as a tab with "restore".
// Right sites.manage. A change of the responsible person applies from today.

import { useEffect, useMemo, useState } from 'react';
import { OfficePage } from '../../components/OfficePage';
import { Button, InfoButton, Tabs, useToast } from '../../components/Controls';
import { sitesApi, type NewSite, type Site, type SitePeople, type SitePerson } from '../../sites/api';
import { useAdminCall } from './Admin';

type Sorting = 'costCenter' | 'address' | 'siteManager';

const name = (p: SitePerson | null | undefined) => (p ? [p.firstName, p.lastName].filter(Boolean).join(' ') : '–');
const foremanText = (p: SitePerson) => `${name(p)}${p.role === 'foreman' ? ' (Vorarbeiter)' : ''}`;
const day = (iso: string | null | undefined) => (iso ? new Date(iso).toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '–');
const today = () => new Date().toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric' });

export function Sites() {
  const [toast, show] = useToast();
  const run = useAdminCall(show);
  const [sites, setSites] = useState<Site[] | null>(null);
  const [people, setPeople] = useState<SitePeople>({ siteManagers: [], siteForemen: [] });
  const [search, setSearch] = useState('');
  const [sorting, setSorting] = useState<Sorting>('costCenter');
  const [creating, setCreating] = useState(false);
  const [question, setQuestion] = useState<Site>();
  const [archived, setArchived] = useState<Site>();

  useEffect(() => {
    void run(sitesApi.active()).then((list) => list && setSites(list));
    void run(sitesApi.people()).then((p) => p && setPeople(p));
  }, [run]);

  const list = useMemo(() => (sites ?? [])
    .filter((s) => `${s.costCenter} ${s.street ?? ''} ${s.postalCodeCity ?? ''} ${s.description ?? ''}`.toLowerCase().includes(search.trim().toLowerCase()))
    .sort((a, b) => sorting === 'costCenter' ? b.costCenter.localeCompare(a.costCenter, undefined, { numeric: true })
      : sorting === 'address' ? (a.street ?? '').localeCompare(b.street ?? '')
        : name(a.siteManager).localeCompare(name(b.siteManager))), [sites, search, sorting]);

  const replace = (next: Site | null) => {
    if (next) setSites((items) => [...(items ?? []).filter((s) => s.id !== next.id), next]);
    return next;
  };
  const archive = async (site: Site) => {
    setQuestion(undefined);
    if (await run(sitesApi.archiveSite(site.id))) {
      setSites((items) => (items ?? []).filter((s) => s.id !== site.id));
      setArchived(site);
    }
  };
  const undo = async (site: Site) => {
    if (replace(await run(sitesApi.restore(site.id)))) setArchived(undefined);
  };

  return (
    <OfficePage title="Baustellen" path={`Baustellen › Aktuelle Kostenstellen · Stand ${today()}`}
      action={<Button color="blue" onClick={() => setCreating(true)}>Baustelle anlegen</Button>}
      bar={<>
        <input className="input" type="search" aria-label="Suchen" placeholder="Kostenstelle, Adresse, Maßnahme" value={search} onChange={(e) => setSearch(e.target.value)} />
        <Tabs label="Sortierung" value={sorting} onChange={setSorting} options={[{ value: 'costCenter', text: 'Kostenstelle' }, { value: 'address', text: 'Adresse' }, { value: 'siteManager', text: 'Bauleiter' }]} />
        <span className="push" />
        <span className="quiet">{list.length} Baustellen</span>
        <InfoButton title="Erklärung Baustellen">
          <span><strong>Ortung:</strong> „✓“ = Die App prüft den Standort bei Start, Pause, Wechsel und Ende gegen die Lage der Baustelle. „ohne“ = Kostenstelle ohne festen Ort (Regie, Kleinaufträge, Gewährleistung). Gespeichert wird nur das Ergebnis des Vergleichs, nie der Ort selbst. Angestellte werden nicht geortet.</span>
          <span><strong>Archiv:</strong> Archivierte Baustellen sind in der App nicht mehr wählbar. Stunden und Zuschläge bleiben erhalten.</span>
          <span><strong>Polier:</strong> Statt eines Poliers kann ein Vorarbeiter verantwortlich sein (z. B. Kleinauftrag). Er bekommt dann die Polier-Oberfläche.</span>
          <span><strong>Wechsel:</strong> Ein neuer Bauleiter oder Polier gilt ab heute. Wer es vorher war, bleibt im Änderungsverlauf.</span>
        </InfoButton>
      </>}>
      {toast}
      {archived && <div className="message green" role="status">Baustelle {archived.costCenter} archiviert. <button type="button" className="link" onClick={() => void undo(archived)}>Rückgängig</button></div>}
      {creating && <CreateForm people={people} onCancel={() => setCreating(false)} onCreate={async (input) => {
        if (replace(await run(sitesApi.create(input)))) { setCreating(false); show(`Baustelle angelegt: ${input.costCenter} - ${input.street}. Sie ist ab sofort in der App wählbar.`); }
      }} />}
      {question && (
        <div className="message orange" role="alertdialog" aria-label="Archivieren">
          Baustelle {question.costCenter} {question.street} archivieren? Sie ist danach in der App nicht mehr wählbar. Stunden und Zuschläge bleiben erhalten.
          <div className="row" style={{ marginTop: 8 }}><Button onClick={() => setQuestion(undefined)}>Abbrechen</Button><Button color="blue" onClick={() => void archive(question)}>Ja, archivieren</Button></div>
        </div>
      )}
      <div className="ctable-wrap"><table className="ctable">
        <thead><tr><th>Kst.</th><th>Adresse</th><th>Baumaßnahme</th><th>Bauleiter</th><th>Polier / verantwortlich</th><th>Ortung</th><th>Archiv</th></tr></thead>
        <tbody>
          {sites === null && <tr><td colSpan={7} className="quiet">Einen Moment …</td></tr>}
          {list.map((s) => (
            <tr key={s.id}>
              <td className="mono"><strong>{s.costCenter}</strong></td>
              <td>{s.street}, <span className="quiet">{s.postalCodeCity}</span></td>
              <td className="short" title={s.description ?? undefined}>{s.description ?? '–'}</td>
              <td>
                <select className="input" aria-label={`Bauleiter ${s.costCenter}`} value={s.siteManager?.personId ?? ''}
                  onChange={async (e) => { if (replace(await run(sitesApi.siteManager(s.id, e.target.value)))) show(`${s.costCenter}: Bauleiter ab heute geändert.`); }}>
                  {!s.siteManager && <option value="">– bitte wählen –</option>}
                  {withCurrent(people.siteManagers, s.siteManager).map((p) => <option key={p.personId} value={p.personId}>{name(p)}</option>)}
                </select>
              </td>
              <td>
                <select className="input" aria-label={`Polier ${s.costCenter}`} value={s.siteForeman?.personId ?? ''}
                  onChange={async (e) => { if (replace(await run(sitesApi.siteForeman(s.id, e.target.value || null)))) show(`${s.costCenter}: Polier ab heute geändert.`); }}>
                  <option value="">–</option>
                  {withCurrent(people.siteForemen, s.siteForeman).map((p) => <option key={p.personId} value={p.personId}>{foremanText(p)}</option>)}
                </select>
              </td>
              <td>{s.locationCheck ? (s.located ? '✓' : '✓ (Lage fehlt)') : 'ohne'}</td>
              <td><Button small onClick={() => setQuestion(s)}>Archivieren</Button></td>
            </tr>
          ))}
          {sites !== null && !list.length && <tr><td colSpan={7} className="quiet">Keine Baustelle gefunden.</td></tr>}
        </tbody>
      </table></div>
    </OfficePage>
  );
}

/** The person now on the site stays choosable, even if the company-wide role changed */
function withCurrent(list: SitePerson[], current: SitePerson | null | undefined): SitePerson[] {
  return current && !list.some((p) => p.personId === current.personId) ? [current, ...list] : list;
}

function CreateForm({ people, onCreate, onCancel }: { people: SitePeople; onCreate: (site: NewSite) => void; onCancel: () => void }) {
  const [form, setForm] = useState({ costCenter: '', street: '', postalCode: '', city: '', siteManagerId: '', siteForemanId: '', locationCheck: true, description: '' });
  const [tried, setTried] = useState(false);
  const set = (field: keyof typeof form) => (e: { target: { value: string } }) => setForm({ ...form, [field]: e.target.value });
  const errors: Partial<Record<keyof typeof form, string>> = {};
  if (!form.costCenter) errors.costCenter = 'Bitte Kostenstelle eintragen.';
  else if (!/^\d{3,5}$/.test(form.costCenter)) errors.costCenter = 'Nur Ziffern, 3 bis 5 Stellen.';
  if (!form.street.trim()) errors.street = 'Bitte Straße und Hausnummer eintragen.';
  if (!/^\d{5}$/.test(form.postalCode)) errors.postalCode = 'Bitte PLZ (5 Ziffern) eintragen.';
  if (!form.city.trim()) errors.city = 'Bitte Ort eintragen.';
  if (!form.siteManagerId) errors.siteManagerId = 'Bitte Bauleiter wählen.';
  const error = (field: keyof typeof form) => tried && errors[field] && <span className="small" style={{ color: 'var(--red-text)' }}>{errors[field]}</span>;
  const field = (key: 'costCenter' | 'street' | 'postalCode' | 'city', label: string, numeric = false) => (
    <label className="field"><span>{label}</span><input value={form[key]} inputMode={numeric ? 'numeric' : undefined} aria-invalid={tried && !!errors[key]} onChange={set(key)} />{error(key)}</label>
  );
  return (
    <section className="office-card" style={{ borderColor: 'var(--blue)' }} aria-label="Baustelle anlegen">
      <h2>Baustelle anlegen</h2>
      <span className="small">Pflichtfelder: Kostenstelle, Straße und Hausnummer, PLZ, Ort, Bauleiter. Baumaßnahme und Polier sind freiwillig.</span>
      <div className="office-form">
        {field('costCenter', 'Kostenstelle', true)}{field('street', 'Straße und Hausnummer')}{field('postalCode', 'PLZ', true)}{field('city', 'Ort')}
        <label className="field"><span>Bauleiter</span>
          <select value={form.siteManagerId} onChange={set('siteManagerId')}><option value="">– bitte wählen –</option>{people.siteManagers.map((p) => <option key={p.personId} value={p.personId}>{name(p)}</option>)}</select>{error('siteManagerId')}
        </label>
        <label className="field"><span>Polier oder verantwortlicher Vorarbeiter (freiwillig)</span>
          <select value={form.siteForemanId} onChange={set('siteForemanId')}><option value="">–</option>{people.siteForemen.map((p) => <option key={p.personId} value={p.personId}>{foremanText(p)}</option>)}</select>
        </label>
        <label className="field"><span>Ortung</span>
          <select value={form.locationCheck ? 'yes' : 'no'} onChange={(e) => setForm({ ...form, locationCheck: e.target.value === 'yes' })}><option value="yes">ja, über die Adresse</option><option value="no">ohne festen Ort</option></select>
        </label>
        <label className="field" style={{ gridColumn: '1 / -1' }}><span>Baumaßnahme (freiwillig)</span><input value={form.description} onChange={set('description')} /></label>
      </div>
      <span className="small">So heißt die Baustelle überall: <strong>{form.costCenter || '[Kostenstelle]'} - {form.street || '[Straße]'}, {form.postalCode || '[PLZ]'} {form.city || '[Ort]'}</strong></span>
      <div className="row"><Button onClick={onCancel}>Abbrechen</Button><Button color="blue" onClick={() => {
        setTried(true);
        if (Object.keys(errors).length) return;
        onCreate({ costCenter: form.costCenter, street: form.street.trim(), postalCode: form.postalCode, city: form.city.trim(), description: form.description.trim() || null,
          locationCheck: form.locationCheck, siteManagerId: form.siteManagerId, siteForemanId: form.siteForemanId || null });
      }}>Baustelle anlegen</Button></div>
    </section>
  );
}

export function SitesArchive() {
  const [toast, show] = useToast();
  const run = useAdminCall(show);
  const [sites, setSites] = useState<Site[] | null>(null);
  const [search, setSearch] = useState('');
  useEffect(() => { void run(sitesApi.archive()).then((list) => list && setSites(list)); }, [run]);
  const list = (sites ?? []).filter((s) => `${s.costCenter} ${s.street ?? ''} ${s.postalCodeCity ?? ''}`.toLowerCase().includes(search.trim().toLowerCase()));
  return (
    <OfficePage title="Baustellenarchiv" path="Baustellen › Archiv · abgeschlossene Kostenstellen"
      bar={<>
        <input className="input" type="search" aria-label="Im Archiv suchen" placeholder="Im Archiv suchen" value={search} onChange={(e) => setSearch(e.target.value)} />
        <span className="push" />
        <span className="quiet">{list.length} Baustellen im Archiv</span>
        <InfoButton title="Erklärung Archiv"><span>Archivierte Baustellen erscheinen nicht mehr in der Baustellenauswahl der Mitarbeiter. Stunden und Zuschläge bleiben erhalten und sind weiter auswertbar. Mit „Wiederherstellen“ kommt eine Baustelle zurück in die aktive Liste, z. B. für Gewährleistungsarbeiten.</span></InfoButton>
      </>}>
      {toast}
      <div className="ctable-wrap"><table className="ctable">
        <thead><tr><th>Kst.</th><th>Adresse</th><th>Baumaßnahme</th><th>Bauleiter</th><th>Abgeschlossen</th><th /></tr></thead>
        <tbody>
          {sites === null && <tr><td colSpan={6} className="quiet">Einen Moment …</td></tr>}
          {list.map((s) => (
            <tr key={s.id}>
              <td className="mono">{s.costCenter}</td><td>{s.street}, {s.postalCodeCity}</td><td>{s.description ?? '–'}</td><td>{name(s.siteManager)}</td><td>{day(s.archivedAt)}</td>
              <td><Button small onClick={async () => {
                if (await run(sitesApi.restore(s.id))) { setSites((items) => (items ?? []).filter((x) => x.id !== s.id)); show(`${s.costCenter} ist wieder in der aktiven Liste.`); }
              }}>Wiederherstellen</Button></td>
            </tr>
          ))}
          {sites !== null && !list.length && <tr><td colSpan={6} className="quiet">Nichts gefunden.</td></tr>}
        </tbody>
      </table></div>
    </OfficePage>
  );
}
