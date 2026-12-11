// Mitarbeiter-Stammdaten (TempoVibe screens/pc/Personal.tsx, PcMitarbeiter): create an employee (the system gives the
// personnel number, it is the username), change master data, group and working time from the next month, vacation,
// children, sick note from day one, the registration letter and locking the access. Right staff.manage.

import { useEffect, useMemo, useState } from 'react';
import { roleText } from '../../auth/api';
import { useSession } from '../../auth/session';
import { OfficePage } from '../../components/OfficePage';
import { Button, Counter, InfoButton, Pill, Tabs, hours, useToast } from '../../components/Controls';
import { staffApi, type Employee, type EmployeeChanges, type EmploymentType, type NewEmployee, type StaffLetter, type WorkingTime } from '../../staff/api';
import { LetterCard, useAdminCall } from './Admin';

const GROUP: Record<EmploymentType, string> = { wage_earner: 'Gewerblich (BRTV)', salaried: 'Angestellt (RTV)', apprentice: 'Auszubildend' };
const GROUP_SHORT: Record<EmploymentType, string> = { wage_earner: 'Gewerblich', salaried: 'Angestellt', apprentice: 'Azubi' };
const ACCESS: Record<string, { text: string; color?: 'green' | 'orange' | 'red' }> = {
  active: { text: 'App aktiv', color: 'green' }, invited: { text: 'Brief verschickt', color: 'orange' }, locked: { text: 'gesperrt', color: 'red' }, none: { text: 'ohne App' },
};
const RULES: Record<EmploymentType, string[]> = {
  wage_earner: ['BRTV Bau: Sommer 41 h, Winter 38 h', 'Zuschläge nach Katalog', 'SIKOFlex-Arbeitszeitkonto (max. 150 h)', 'Ortung beim Stempeln'],
  apprentice: ['Ausbildungstarif, kein Arbeitszeitkonto', 'Berufsschultage aus dem Stundenplan', 'Ortung beim Stempeln'],
  salaried: ['RTV Angestellte', 'Mehrstunden-Konto (ab 100 h Genehmigung GL)', 'keine Ortung', 'Freigabe durch Bauleitung bzw. Oberbauleitung'],
};
/** Company-wide roles the staff office gives (management and admin only in "Benutzer und Rollen") */
const ROLES = ['skilled_worker', 'helper', 'foreman', 'site_foreman', 'site_manager', 'senior_site_manager', 'work_preparation', 'purchasing',
  'payroll', 'accounting', 'billing', 'commercial_management'];
const BRIEF_DAYS = 14;

const listName = (e: Employee) => [e.lastName, e.firstName].filter(Boolean).join(', ');
const fullName = (e: Employee) => [e.firstName, e.lastName].filter(Boolean).join(' ');
const day = (iso: string | null | undefined) => (iso ? new Date(iso.length === 10 ? `${iso}T12:00:00` : iso).toLocaleDateString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '–');
const plusDays = (days: number) => { const d = new Date(); d.setDate(d.getDate() + days); return d.toLocaleDateString('sv-SE'); };
const number = (text: string) => Number(text.replace(',', '.'));
const timeText = (w: WorkingTime) => w.weeklyHours == null
  ? 'tariflich: Sommer 41 h (Mo–Do 8,5 h, Fr 7 h), Winter 38 h'
  : `${hours(w.weeklyHours)} in der Woche (Mo–Do ${hours(w.targetMonThu)}, Fr ${hours(w.targetFri)})`;
const approver = (e: Employee) => e.role === 'site_foreman' ? 'Bauleitung (direkt)' : e.role === 'site_manager' ? 'Oberbauleitung'
  : e.employmentType === 'salaried' ? 'Vorgesetzter (Oberbauleitung)' : 'Polier, dann Bauleitung';

export function Staff() {
  const [toast, show] = useToast();
  const run = useAdminCall(show);
  const [staff, setStaff] = useState<Employee[] | null>(null);
  const [search, setSearch] = useState('');
  const [group, setGroup] = useState<'all' | EmploymentType>('all');
  const [selected, setSelected] = useState<string>();
  const [creating, setCreating] = useState(false);

  useEffect(() => { void run(staffApi.list()).then((list) => list && setStaff(list)); }, [run]);

  const all = staff ?? [];
  const list = useMemo(() => all.filter((e) => (group === 'all' || e.employmentType === group)
    && `${e.firstName} ${e.lastName} ${e.personnelNumber ?? ''}`.toLowerCase().includes(search.trim().toLowerCase())), [all, group, search]);
  const employee = all.find((e) => e.id === selected) ?? list[0];
  const invited = all.filter((e) => e.accessStatus === 'invited');
  const locked = all.filter((e) => e.accessStatus === 'locked');

  /** Puts the changed employee into the list */
  const changed = (next: Employee | null, text?: string, color: 'green' | 'orange' = 'green') => {
    if (!next) return false;
    setStaff((items) => {
      const rest = (items ?? []).filter((e) => e.id !== next.id);
      return [...rest, next].sort((a, b) => listName(a).localeCompare(listName(b)));
    });
    setSelected(next.id);
    if (text) show(text, color);
    return true;
  };

  return (
    <OfficePage title="Mitarbeiter-Stammdaten" path="Personal › Stammdaten"
      action={<Button color="blue" onClick={() => setCreating(true)}>+ Mitarbeiter anlegen</Button>}
      bar={<>
        <input className="input" type="search" aria-label="Suche" placeholder="Name oder Pers.-Nr." value={search} onChange={(e) => setSearch(e.target.value)} />
        <Tabs label="Gruppe" value={group} onChange={setGroup} options={[
          { value: 'all', text: `Alle (${all.length})` }, { value: 'wage_earner', text: 'Gewerblich' }, { value: 'salaried', text: 'Angestellt' }, { value: 'apprentice', text: 'Azubis' },
        ]} />
        <span className="push" />
        <Counter count={invited.length} text="Brief verschickt" color="orange" right>
          <strong>Registrierungsbrief verschickt, App noch nicht aktiv</strong>
          <ul>{invited.map((e) => <li key={e.id}><button type="button" className="link small" onClick={() => setSelected(e.id)}>{listName(e)}</button>{e.letterValidUntil ? ` · gültig bis ${day(e.letterValidUntil)}` : ''}</li>)}</ul>
        </Counter>
        <Counter count={locked.length} text="gesperrt" color="grey" right>
          <ul>{locked.map((e) => <li key={e.id}><button type="button" className="link small" onClick={() => setSelected(e.id)}>{listName(e)}</button></li>)}</ul>
        </Counter>
        <InfoButton title="Erklärung Stammdaten">
          <span>Den App-Zugang bekommt der Mitarbeiter per Registrierungsbrief mit Einmal-Passwort (Post, {BRIEF_DAYS} Tage gültig). Bei der ersten Anmeldung legt er sofort ein eigenes Passwort fest; danach bleibt sein Handy angemeldet. Das eigene Passwort sieht niemand, auch die Verwaltung nicht.</span>
          <span>Gruppe und Arbeitszeit gelten frühestens ab dem nächsten Monat, weil der laufende Monat schon in der Abrechnung ist. Kontaktdaten, Kinder und Urlaubsanspruch gelten sofort. Jede Änderung steht im Änderungsverlauf.</span>
        </InfoButton>
      </>}>
      {toast}
      {creating && <CreateForm onCancel={() => setCreating(false)} onCreate={async (input) => {
        if (changed(await run(staffApi.create(input)), `${input.firstName} ${input.lastName} angelegt, noch ohne App-Zugang. Den Registrierungsbrief erstellst du unter „App-Zugang“.`)) setCreating(false);
      }} />}
      {staff === null ? <p className="quiet" role="status">Einen Moment …</p> : (
        <div className="list-detail">
          <div className="pick-list" aria-label="Mitarbeiter">
            <span className="quiet" style={{ padding: '8px 14px 4px' }}>{list.length} Mitarbeiter</span>
            {list.map((e) => (
              <button key={e.id} type="button" aria-pressed={e.id === employee?.id} onClick={() => setSelected(e.id)}>
                <strong>{listName(e)}</strong>
                <span className="small">{e.personnelNumber} · {GROUP_SHORT[e.employmentType]} · {e.role ? roleText(e.role) : '–'} {e.accessStatus !== 'active' && <Pill color={ACCESS[e.accessStatus ?? 'none']?.color}>{ACCESS[e.accessStatus ?? 'none']?.text}</Pill>}</span>
              </button>
            ))}
            {list.length === 0 && <span className="quiet" style={{ padding: 14 }}>Niemand passt zu Suche und Gruppe.</span>}
          </div>
          {employee && <Detail key={employee.id} employee={employee} run={run} changed={changed} show={show} />}
        </div>
      )}
    </OfficePage>
  );
}

function CreateForm({ onCreate, onCancel }: { onCreate: (input: NewEmployee) => void; onCancel: () => void }) {
  const [form, setForm] = useState<NewEmployee>({ firstName: '', lastName: '', employmentType: 'wage_earner', role: 'skilled_worker', entryDate: plusDays(7), email: '', contactPhone: '' });
  const [error, setError] = useState('');
  const set = (field: keyof NewEmployee) => (e: { target: { value: string } }) => { setForm({ ...form, [field]: e.target.value }); setError(''); };
  const create = () => {
    if (!form.firstName.trim() || !form.lastName.trim()) return setError('Bitte Vor- und Nachnamen eintragen.');
    if (form.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) return setError('Die E-Mail-Adresse sieht nicht gültig aus.');
    onCreate({ ...form, firstName: form.firstName.trim(), lastName: form.lastName.trim(), email: form.email?.trim() || null, contactPhone: form.contactPhone?.trim() || null });
  };
  return (
    <section className="office-card" aria-label="Mitarbeiter anlegen" style={{ borderColor: 'var(--blue)' }}>
      <h2>Mitarbeiter anlegen</h2>
      <div className="office-form">
        <label className="field"><span>Vorname</span><input value={form.firstName} onChange={set('firstName')} /></label>
        <label className="field"><span>Nachname</span><input value={form.lastName} onChange={set('lastName')} /></label>
        <label className="field"><span>Gruppe</span>
          <select value={form.employmentType} onChange={(e) => { const type = e.target.value as EmploymentType; setForm({ ...form, employmentType: type, role: type === 'salaried' ? 'work_preparation' : type === 'apprentice' ? 'helper' : 'skilled_worker' }); }}>
            <option value="wage_earner">Gewerblich</option><option value="salaried">Angestellt</option><option value="apprentice">Auszubildend</option>
          </select>
        </label>
        <label className="field"><span>Funktion (Rolle)</span>
          <select value={form.role} onChange={set('role')}>{ROLES.map((r) => <option key={r} value={r}>{roleText(r)}</option>)}</select>
        </label>
        <label className="field"><span>Eintritt</span><input type="date" value={form.entryDate} onChange={set('entryDate')} /></label>
        <label className="field"><span>E-Mail-Adresse (freiwillig)</span><input type="email" value={form.email ?? ''} onChange={set('email')} /></label>
        <label className="field"><span>Handynummer (freiwillig)</span><input value={form.contactPhone ?? ''} onChange={set('contactPhone')} /></label>
      </div>
      <span className="small">Den App-Zugang bekommt der Mitarbeiter per Registrierungsbrief mit Einmal-Passwort (Post). Die Personalnummer vergibt das System, sie ist der Benutzername.</span>
      {error && <div role="alert" className="message red">{error}</div>}
      <div className="row"><Button onClick={onCancel}>Abbrechen</Button><Button color="blue" onClick={create}>Anlegen</Button></div>
    </section>
  );
}

type Run = ReturnType<typeof useAdminCall>;
type Changed = (next: Employee | null, text?: string, color?: 'green' | 'orange') => boolean;

function Detail({ employee: e, run, changed, show }: { employee: Employee; run: Run; changed: Changed; show: (text: string, color?: 'green' | 'orange' | 'red') => void }) {
  const { state } = useSession();
  const maySickNote = state.kind === 'signed_in' && 'staff.sick_note_day_one' in state.session.account.permissions;
  const [tab, setTab] = useState<'employment' | 'time' | 'app'>('employment');
  const [letter, setLetter] = useState<StaffLetter>();
  const [lockQuestion, setLockQuestion] = useState(false);
  // What applies at once: one form, saved together
  const initial = (): EmployeeChanges => ({
    contactPhone: e.contactPhone ?? '', email: e.email ?? '', exitDate: e.exitDate ?? '', under18: e.under18, singleParent: e.singleParent,
    usesApp: e.usesApp, vacationDaysPerYear: e.vacationDaysPerYear ?? 30, children: e.children,
  });
  const [form, setForm] = useState<EmployeeChanges>(initial);
  const [vacation, setVacation] = useState(String(e.vacationDaysPerYear ?? 30));
  const [child, setChild] = useState('');
  const dirty = JSON.stringify({ ...form, vacationDaysPerYear: Number(vacation) }) !== JSON.stringify(initial());

  const save = async () => {
    const days = Number(vacation);
    if (!(days >= 20 && days <= 40)) return show('Urlaubsanspruch bitte zwischen 20 und 40 Arbeitstagen.', 'red');
    if (form.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) return show('Die E-Mail-Adresse sieht nicht gültig aus.', 'red');
    changed(await run(staffApi.change(e.id, {
      ...form, vacationDaysPerYear: days, contactPhone: form.contactPhone?.trim() || null, email: form.email?.trim() || null, exitDate: form.exitDate || null,
    })), 'Gespeichert.');
  };
  const issueLetter = async () => {
    const issued = await run(staffApi.letter(e.id));
    if (!issued) return;
    setLetter(issued);
    const list = await run(staffApi.list());
    changed(list?.find((x) => x.id === e.id) ?? null);
  };
  const access = ACCESS[e.accessStatus ?? 'none'] ?? { text: 'ohne App' };

  return (
    <div className="column" style={{ display: 'flex', flexDirection: 'column', gap: 12 }}>
      <section className="office-card">
        <div className="row" style={{ justifyContent: 'space-between' }}>
          <div><h2>{fullName(e)}</h2><span className="quiet">{e.personnelNumber} · {e.role ? roleText(e.role) : '–'} · {GROUP[e.employmentType]}</span></div>
          <Button color="blue" disabled={!dirty} onClick={() => void save()}>Speichern</Button>
        </div>
        <Tabs label="Bereich" value={tab} onChange={setTab} options={[
          { value: 'employment', text: 'Beschäftigung' }, { value: 'time', text: 'Arbeitszeit und Urlaub' },
          { value: 'app', text: <>App-Zugang {e.accessStatus !== 'active' && <Pill color={access.color}>{access.text}</Pill>}</> },
        ]} />
      </section>

      {tab === 'employment' && (
        <section className="office-card">
          <dl className="facts">
            <dt>Personalnummer</dt><dd className="mono">{e.personnelNumber}</dd>
            <dt>Eintritt</dt><dd>{day(e.entryDate)}</dd>
            <dt>Funktion</dt><dd>{e.role ? roleText(e.role) : '–'}</dd>
            <dt>Freigabe der Stunden</dt><dd>{approver(e)}</dd>
          </dl>
          <div className="field">
            <label className="check"><input type="checkbox" checked={e.sickNoteDayOne} disabled={!maySickNote}
              onChange={async (x) => { const required = x.target.checked; changed(await run(staffApi.sickNoteDayOne(e.id, required)), required ? 'Krankschreibung ab dem 1. Tag verlangt.' : 'Krankschreibung wieder wie üblich ab dem 4. Tag.'); }} /> Krankschreibung ab dem 1. Krankheitstag verlangen</label>
            <span className="small">Gesetzlich erlaubt (§ 5 Abs. 1 Satz 3 EFZG), gedacht für Einzelfälle. Die App sagt dann bei der Krankmeldung „Du brauchst ab heute eine Krankschreibung“, und der Nachweis fehlt schon ab Tag 1. {maySickNote ? '' : 'Ändern dürfen nur Oberbauleitung, Geschäftsleitung und Administrator.'}</span>
          </div>
          <label className="field"><span>Austritt am</span><input type="date" value={form.exitDate ?? ''} onChange={(x) => setForm({ ...form, exitDate: x.target.value })} /></label>
          {form.exitDate && <span className="small">Nach dem Austritt wird der App-Zugang gesperrt. Daten bleiben nach den Aufbewahrungsfristen erhalten.</span>}
          <span className="small">Es gelten automatisch: {RULES[e.employmentType].join(' · ')}. Die Gruppe änderst du unter „Arbeitszeit und Urlaub“.</span>
          {e.employmentType === 'apprentice' && (
            <label className="check"><input type="checkbox" checked={form.under18} onChange={(x) => setForm({ ...form, under18: x.target.checked })} /> Unter 18 Jahre (Jugendarbeitsschutzgesetz): höchstens 8 h am Tag, 40 h in der Woche, keine Arbeit zwischen 20 und 6 Uhr</label>
          )}
        </section>
      )}

      {tab === 'time' && <>
        <WorkingTimeCard employee={e} run={run} changed={changed} />
        <section className="office-card">
          <h2>Urlaub und Kinder</h2>
          <span className="small">Gilt sofort, gespeichert mit „Speichern“ oben.</span>
          <label className="field"><span>Urlaubsanspruch pro Jahr (Arbeitstage, Schwerbehinderung: 35)</span><input className="input narrow" inputMode="numeric" value={vacation} onChange={(x) => setVacation(x.target.value.replace(/\D/g, ''))} /></label>
          <div className="field"><span>Kinder unter 12 Jahren (für Kinderkrankentage)</span>
            <div className="row">
              {(form.children ?? []).length ? (form.children ?? []).map((k) => <span key={k} className="pill">{k} <button type="button" className="link" aria-label={`Kind ${k} entfernen`} onClick={() => setForm({ ...form, children: (form.children ?? []).filter((c) => c !== k) })}>×</button></span>) : <span className="small">keine eingetragen</span>}
              <input className="input narrow" placeholder="MM/JJJJ" aria-label="Geburtsmonat und -jahr" value={child} onChange={(x) => setChild(x.target.value)} />
              <Button small onClick={() => {
                if (/^(0[1-9]|1[0-2])\/20\d\d$/.test(child) && !(form.children ?? []).includes(child)) { setForm({ ...form, children: [...(form.children ?? []), child] }); setChild(''); }
                else show('Bitte Geburtsmonat und -jahr als MM/JJJJ eintragen.', 'red');
              }}>+ Kind</Button>
            </div>
            <span className="small">Es wird kein Name gespeichert, nur Geburtsmonat und -jahr.</span>
          </div>
          <label className="check"><input type="checkbox" checked={form.singleParent} onChange={(x) => setForm({ ...form, singleParent: x.target.checked })} /> Alleinerziehend</label>
          {(form.children ?? []).length > 0 && <span className="small">Kinderkrankentage: bis zu {(form.singleParent ? 2 : 1) * 15 * (form.children ?? []).length} Arbeitstage im Jahr (gesetzlich, Stand 2026).</span>}
        </section>
      </>}

      {tab === 'app' && (
        <section className="office-card">
          <div className="office-form">
            <label className="field"><span>E-Mail-Adresse (freiwillig; bei Büro-Rollen für die Office-Anmeldung)</span><input type="email" value={form.email ?? ''} onChange={(x) => setForm({ ...form, email: x.target.value })} /></label>
            <label className="field"><span>Handynummer (freiwillig)</span><input value={form.contactPhone ?? ''} onChange={(x) => setForm({ ...form, contactPhone: x.target.value })} /></label>
          </div>
          <span className="small">Die Handynummer ist nur Kontaktangabe für das Büro. Für die Anmeldung in der App ist sie nicht nötig.</span>
          <label className="check"><input type="checkbox" checked={!form.usesApp} onChange={(x) => setForm({ ...form, usesApp: !x.target.checked })} /> Kein Smartphone</label>
          {!form.usesApp && <div className="message blue">Kein Smartphone: Der Polier erfasst die Stunden. Bestätigt wird mit der PIN am Handy des Poliers.</div>}
          {letter && <LetterCard user={e} letter={letter} onClose={() => setLetter(undefined)} />}
          <div className="row">
            {e.usesApp && e.accessStatus !== 'active' && e.accessStatus !== 'locked' && <Button color="blue" onClick={() => void issueLetter()}>{e.letterValidUntil ? 'Neuen Brief erstellen (alter wird ungültig)' : 'Registrierungsbrief erstellen'}</Button>}
            {e.usesApp && e.accessStatus === 'active' && <Button onClick={() => void issueLetter()}>Passwort zurücksetzen (neuer Brief)</Button>}
            {(e.accessStatus === 'active' || e.accessStatus === 'invited') && <Button color="red" onClick={() => setLockQuestion(true)}>Zugang sperren</Button>}
          </div>
          {e.accessStatus === 'locked' && <span className="small">Der Zugang ist gesperrt. Entsperren kann der Administrator unter „Benutzer und Rollen“.</span>}
          {lockQuestion && (
            <div className="message red" role="alertdialog" aria-label="Zugang sperren">
              <span>{fullName(e)} wird auf allen Handys sofort abgemeldet. Erfasste Stunden und der Änderungsverlauf bleiben erhalten.</span>
              <div className="row" style={{ marginTop: 8 }}>
                <Button onClick={() => setLockQuestion(false)}>Abbrechen</Button>
                <Button color="red" onClick={async () => { setLockQuestion(false); changed(await run(staffApi.lock(e.id)), 'Zugang gesperrt.', 'orange'); }}>Ja, sperren</Button>
              </div>
            </div>
          )}
          {e.letterValidUntil && <span className="small">Brief erstellt am {day(e.letterIssuedAt)}, Einmal-Passwort gültig bis {day(e.letterValidUntil)} und nur für die erste Anmeldung.</span>}
          <span className="quiet">Das Einmal-Passwort ist nur beim Erstellen sichtbar und wird nicht lesbar gespeichert.</span>
        </section>
      )}
    </div>
  );
}

/** Group and working time with valid from: at the earliest the 1st of the next month */
function WorkingTimeCard({ employee: e, run, changed }: { employee: Employee; run: Run; changed: Changed }) {
  const base = e.plannedWorkingTimes.at(-1) ?? e.workingTime;
  const [type, setType] = useState<EmploymentType>(base?.employmentType ?? e.employmentType);
  const [deviating, setDeviating] = useState(base?.weeklyHours != null && type !== 'salaried');
  const [weekly, setWeekly] = useState(String(base?.weeklyHours ?? (type === 'salaried' ? 38 : 41)).replace('.', ','));
  const [from, setFrom] = useState(e.earliestWorkingTimeChange);
  const salaried = type === 'salaried';
  const weeklyHours = salaried || deviating ? number(weekly) : null;
  const valid = weeklyHours === null || (weeklyHours >= 1 && weeklyHours <= 48);
  const submit = async () => {
    changed(await run(staffApi.workingTime(e.id, from, type, weeklyHours)), `Gespeichert. Gruppe und Arbeitszeit gelten ab ${day(from)}.`);
  };
  return (
    <section className="office-card">
      <h2>Gruppe und Arbeitszeit</h2>
      <span className="text">Heute: {GROUP[e.employmentType]}, {e.workingTime ? timeText(e.workingTime) : 'noch keine Arbeitszeit'}</span>
      {e.plannedWorkingTimes.map((w) => <div key={w.validFrom} className="message blue">Ab {day(w.validFrom)}: {GROUP[w.employmentType]}, {timeText(w)}</div>)}
      <Tabs label="Beschäftigtengruppe" value={type} onChange={setType} options={(['wage_earner', 'salaried', 'apprentice'] as EmploymentType[]).map((g) => ({ value: g, text: GROUP[g] }))} />
      <span className="small">Es gelten automatisch: {RULES[type].join(' · ')}</span>
      {!salaried && <Tabs label="Arbeitszeit" value={deviating ? 'deviating' : 'tariff'} onChange={(v) => setDeviating(v === 'deviating')} options={[{ value: 'tariff', text: 'Tariflich (BRTV)' }, { value: 'deviating', text: 'Abweichend (Teilzeit)' }]} />}
      {!salaried && !deviating
        ? <span className="text">Sommer 41 h (Mo–Do 8,5 h, Fr 7 h) · Winter 38 h (Mo–Do 8 h, Fr 6 h)</span>
        : <label className="field"><span>Wochenarbeitszeit laut Arbeitsvertrag (Stunden)</span><input className="input narrow" inputMode="decimal" value={weekly} onChange={(x) => setWeekly(x.target.value)} /></label>}
      {!valid && <span className="small" role="alert">Wochenarbeitszeit bitte zwischen 1 und 48 Stunden.</span>}
      <div className="row">
        <label className="field" style={{ flexDirection: 'row', alignItems: 'center', gap: 8 }}><span>gilt ab</span>
          <input type="date" min={e.earliestWorkingTimeChange} value={from} onChange={(x) => setFrom(x.target.value < e.earliestWorkingTimeChange ? e.earliestWorkingTimeChange : x.target.value)} />
        </label>
        <Button color="blue" disabled={!valid || !from} onClick={() => void submit()}>Ab {day(from)} übernehmen</Button>
      </div>
      <span className="small">Frühestens ab {day(e.earliestWorkingTimeChange)} (der laufende Monat ist schon in der Abrechnung). Die Stunden gelten als Soll für Arbeitszeitkonto, Kalender, Urlaubsanträge und Betriebsurlaub.</span>
    </section>
  );
}
