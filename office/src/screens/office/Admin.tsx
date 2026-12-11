// "Benutzer und Rollen" (TempoVibe screens/pc/Leitung.tsx, PcAdmin): users with their company-wide role and access,
// a new letter, the reset of the second factor, the technical protocol; and the rights per role as a tab
// (docs/rights.md). The admin only manages: no hours, absences, wages or costs.

import { useCallback, useEffect, useMemo, useState } from 'react';
import { adminApi, failureText, type LogEntry, type NewUser, type RightsMatrix, type Scope, type User, type Letter } from '../../admin/api';
import type { ApiResult } from '../../auth/api';
import { roleText } from '../../auth/api';
import { useSession } from '../../auth/session';
import { OfficePage } from '../../components/OfficePage';
import { Button, Counter, InfoButton, Pill, useToast } from '../../components/Controls';

/** Roles the admin gives company-wide (own staff; the subcontractor roles come with the subcontractors) */
const ROLES = ['management', 'commercial_management', 'accounting', 'payroll', 'billing', 'work_preparation', 'purchasing',
  'senior_site_manager', 'site_manager', 'site_foreman', 'foreman', 'skilled_worker', 'helper', 'admin'];
const SITE_ROLE_TEXT: Record<string, string> = { site_manager: 'Bauleitung', site_foreman: 'Polier', foreman: 'Vorarbeiter' };
const ACCESS_TEXT: Record<string, string> = { none: 'ohne App', invited: 'eingeladen', active: 'aktiv', locked: 'gesperrt' };
const fullName = (u: { firstName: string; lastName: string }) => [u.firstName, u.lastName].filter(Boolean).join(' ');
const listName = (u: User) => [u.lastName, u.firstName].filter(Boolean).join(', ');
const dateTime = (iso: string) => new Date(iso).toLocaleString('de-DE', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });

/** Answer of the API, or a toast with the reason; an ended session sends back to the sign-in */
export function useAdminCall(show: (text: string, color?: 'green' | 'orange' | 'red') => void) {
  const { ended } = useSession();
  return useCallback(async <T,>(request: Promise<ApiResult<T>>): Promise<T | null> => {
    const result = await request;
    if (result.kind === 'ok') return result.data;
    const text = failureText(result);
    if (text === null) ended('Du warst 30 Minuten nicht aktiv und wurdest abgemeldet. Bitte melde dich neu an.');
    else show(text, 'red');
    return null;
  }, [ended, show]);
}

export function Admin() {
  const [toast, show] = useToast();
  const run = useAdminCall(show);
  const { state } = useSession();
  const me = state.kind === 'signed_in' ? state.session.account.personId : '';
  const [users, setUsers] = useState<User[] | null>(null);
  const [log, setLog] = useState<LogEntry[]>([]);
  const [filter, setFilter] = useState('');
  const [selected, setSelected] = useState<string>();
  const [creating, setCreating] = useState(false);
  const [letter, setLetter] = useState<{ user: User; letter: Letter }>();

  const load = useCallback(async () => {
    const [list, entries] = await Promise.all([run(adminApi.users()), run(adminApi.log())]);
    if (list) setUsers(list);
    if (entries) setLog(entries);
  }, [run]);
  useEffect(() => { void load(); }, [load]);

  const people = useMemo(() => (users ?? []).filter((u) => !filter || u.role === filter), [users, filter]);
  const user = users?.find((u) => u.id === selected) ?? people[0];
  const invited = (users ?? []).filter((u) => u.accessStatus === 'invited');
  const locked = (users ?? []).filter((u) => u.accessStatus === 'locked');

  /** Puts the changed user into the list and reloads the protocol */
  const changed = async (next: User | null, text: string, color: 'green' | 'orange' = 'green') => {
    if (!next) return;
    setUsers((list) => (list ?? []).some((u) => u.id === next.id) ? (list ?? []).map((u) => (u.id === next.id ? next : u)) : [...(list ?? []), next].sort((a, b) => listName(a).localeCompare(listName(b))));
    setSelected(next.id);
    show(text, color);
    const entries = await run(adminApi.log());
    if (entries) setLog(entries);
  };
  const pick = (u: User) => <li key={u.id}><button type="button" className="link small" onClick={() => setSelected(u.id)}>{fullName(u)}</button></li>;

  return (
    <OfficePage title="Benutzer und Rollen" path="Administrator › Benutzer, Rollen und Zugänge"
      action={<Button color="blue" onClick={() => setCreating(!creating)}>Benutzer anlegen</Button>}
      bar={<>
        <select className="input" aria-label="Rolle filtern" value={filter} onChange={(e) => setFilter(e.target.value)}>
          <option value="">Rolle: alle</option>
          {ROLES.map((r) => <option key={r} value={r}>{roleText(r)}</option>)}
        </select>
        <span className="quiet">{people.length} von {users?.length ?? 0} Benutzern</span>
        <span className="push" />
        <Counter count={invited.length} text="eingeladen, noch nicht angemeldet" color="grey" right><ul>{invited.map(pick)}</ul></Counter>
        <Counter count={locked.length} text="gesperrt" color="grey" right><ul>{locked.map(pick)}</ul></Counter>
        <InfoButton title="Erklärung Benutzer und Rollen">
          <span>Der Administrator verwaltet nur. Stunden, Abwesenheiten, Krankschreibungen, Löhne, Kosten und Stundensätze der Nachunternehmer sieht er nicht.</span>
          <span>Mitarbeiter-Stammdaten wie Eintritt und Urlaubsanspruch pflegt Personal / HR / Lohn, nicht der Administrator.</span>
          <span>Polier, Vorarbeiter und Bauleiter einer Baustelle trägst du unter „Baustellen“ ein.</span>
          <span><strong>Brief:</strong> Der Brief mit dem Einmal-Passwort ist der Weg zur ersten Anmeldung, auch nach vergessenem Passwort. Das Einmal-Passwort siehst du nur einmal, es gilt 14 Tage.</span>
          <span><strong>Zugang sperren:</strong> keine Anmeldung mehr, das Handy und das Office werden sofort abgemeldet. Für ein verlorenes Handy.</span>
          <span><strong>2. Faktor zurücksetzen:</strong> wenn die Authenticator-App fehlt (neues Handy). Bei der nächsten Office-Anmeldung wird ein neuer QR-Code gescannt.</span>
          <span><strong>Protokoll:</strong> nur technische Einträge (Anmeldungen und Änderungen an Zugängen und Rechten), keine Inhalte.</span>
        </InfoButton>
      </>}>
      {toast}
      {creating && <NewUserForm onCreate={async (input) => {
        const created = await run(adminApi.create(input));
        if (created) { setCreating(false); await changed(created, 'Angelegt. Als Nächstes den Brief mit dem Einmal-Passwort erstellen.'); }
      }} />}
      {letter && <LetterCard user={letter.user} letter={letter.letter} onClose={() => setLetter(undefined)} />}
      {users === null ? <p className="quiet" role="status">Einen Moment …</p> : (
        <div className="list-detail">
          <div className="pick-list" role="listbox" aria-label="Benutzer">
            {people.map((u) => (
              <button key={u.id} type="button" role="option" aria-selected={u.id === user?.id} aria-pressed={u.id === user?.id} onClick={() => setSelected(u.id)}>
                <strong>{listName(u)}</strong>
                <span className="small">{u.role ? roleText(u.role) : 'ohne Rolle'} · {u.accessStatus ? ACCESS_TEXT[u.accessStatus] : 'kein Zugang'}</span>
              </button>
            ))}
          </div>
          {user && <UserCard user={user} isMe={user.id === me}
            onRole={async (role) => changed(await run(adminApi.setRole(user.id, role)), 'Rolle geändert.')}
            onLetter={async () => {
              const issued = await run(adminApi.letter(user.id));
              if (issued) { setLetter({ user, letter: issued }); await changed({ ...user, accessStatus: 'invited' }, 'Brief erstellt.'); }
            }}
            onLock={async () => {
              if (window.confirm(`Zugang von ${fullName(user)} sperren? Handy und Office werden sofort abgemeldet.`)) await changed(await run(adminApi.lock(user.id)), 'Zugang gesperrt. Alle Geräte sind abgemeldet.', 'orange');
            }}
            onUnlock={async () => changed(await run(adminApi.unlock(user.id)), 'Zugang entsperrt.')}
            onResetSecondFactor={async () => {
              if (window.confirm(`2. Faktor von ${fullName(user)} zurücksetzen? Die Authenticator-App und die Wiederherstellungscodes gelten dann nicht mehr.`)) await changed(await run(adminApi.resetSecondFactor(user.id)), '2. Faktor zurückgesetzt. Bei der nächsten Office-Anmeldung wird ein neuer QR-Code gescannt.');
            }} />}
        </div>
      )}
      <section className="office-card">
        <h2>Protokoll (nur technische Einträge)</h2>
        <div className="ctable-wrap" style={{ maxHeight: 340 }}>
          <table className="ctable">
            <thead><tr><th>Zeit</th><th>Wer</th><th>Was</th></tr></thead>
            <tbody>
              {log.map((e) => { const what = logText(e); return <tr key={e.id}><td>{dateTime(e.occurredAt)}</td><td>{e.actor ?? 'System'}</td><td className="short" title={what}>{what}</td></tr>; })}
            </tbody>
          </table>
        </div>
      </section>
    </OfficePage>
  );
}

function UserCard({ user, isMe, onRole, onLetter, onLock, onUnlock, onResetSecondFactor }: {
  user: User; isMe: boolean;
  onRole: (role: string) => void; onLetter: () => void; onLock: () => void; onUnlock: () => void; onResetSecondFactor: () => void;
}) {
  const status = user.accessStatus;
  return (
    <section className="office-card">
      <h2 style={{ fontSize: 22 }}>{fullName(user)}</h2>
      <span className="small">Personalnummer {user.personnelNumber ?? '–'} · {user.email ?? 'keine E-Mail-Adresse'}</span>
      <label className="field"><span>Rolle firmenweit</span>
        <select value={user.role ?? ''} onChange={(e) => onRole(e.target.value)}>
          {!user.role && <option value="">ohne Rolle</option>}
          {ROLES.map((r) => <option key={r} value={r}>{roleText(r)}</option>)}
        </select>
      </label>
      <strong>Rollen je Baustelle</strong>
      {user.siteRoles.length ? user.siteRoles.map((r, i) => (
        <div key={i} className="row between"><span>{SITE_ROLE_TEXT[r.role] ?? r.role} · {r.site}</span><span className="small quiet">aus der Baustellenliste</span></div>
      )) : <span className="small quiet">Keine Rolle je Baustelle.</span>}
      <strong>Zugang</strong>
      <div className="row">
        <Pill color={status === 'active' ? 'green' : status === 'locked' ? 'red' : 'orange'}>{status ? ACCESS_TEXT[status] : 'kein Zugang'}</Pill>
        <Pill color={user.secondFactor ? 'green' : undefined}>{user.secondFactor ? '2. Faktor eingerichtet' : 'ohne 2. Faktor'}</Pill>
      </div>
      <div className="row">
        <Button disabled={status === 'locked'} title={status === 'locked' ? 'Erst entsperren' : undefined} onClick={onLetter}>{status === 'active' ? 'Neuen Brief (Passwort vergessen)' : 'Brief mit Einmal-Passwort'}</Button>
        {user.secondFactor && <Button onClick={onResetSecondFactor}>2. Faktor zurücksetzen</Button>}
        {status === 'locked'
          ? <Button onClick={onUnlock}>Entsperren</Button>
          : <Button color="red" disabled={isMe} title={isMe ? 'Den eigenen Zugang kannst du nicht sperren' : undefined} onClick={onLock}>Zugang sperren</Button>}
      </div>
    </section>
  );
}

export function LetterCard({ user, letter, onClose }: { user: { firstName: string; lastName: string }; letter: Letter; onClose: () => void }) {
  const until = new Date(letter.validUntil).toLocaleDateString('de-DE');
  return (
    <section className="office-card" role="alert" style={{ borderColor: 'var(--blue)' }}>
      <h2>Brief für {fullName(user)}</h2>
      <p className="text">Diese Angaben kommen in den Brief. Das Einmal-Passwort siehst du nur jetzt, gespeichert wird es nicht lesbar.</p>
      <div className="row" style={{ gap: 24 }}>
        <span>Benutzername <strong>{letter.username}</strong></span>
        <span>Einmal-Passwort <strong style={{ fontFamily: 'monospace', fontSize: 20 }}>{letter.oneTimePassword}</strong></span>
        <span>gültig bis <strong>{until}</strong></span>
      </div>
      <div className="row"><Button color="blue" onClick={onClose}>Übernommen, schließen</Button></div>
    </section>
  );
}

function NewUserForm({ onCreate }: { onCreate: (user: NewUser) => void }) {
  const [form, setForm] = useState<NewUser>({ personnelNumber: '', firstName: '', lastName: '', email: '', role: 'skilled_worker', employmentType: 'wage_earner' });
  const set = (field: keyof NewUser) => (e: { target: { value: string } }) => setForm({ ...form, [field]: e.target.value });
  const emailOk = !form.email || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim());
  const ready = form.personnelNumber.trim() && form.firstName.trim() && form.lastName.trim() && emailOk;
  return (
    <section className="office-card">
      <h2>Neuer Benutzer</h2>
      <div className="office-form">
        <label className="field"><span>Personalnummer (Benutzername)</span><input value={form.personnelNumber} onChange={set('personnelNumber')} /></label>
        <label className="field"><span>Vorname</span><input value={form.firstName} onChange={set('firstName')} /></label>
        <label className="field"><span>Nachname</span><input value={form.lastName} onChange={set('lastName')} /></label>
        <label className="field"><span>E-Mail (für die Office-Anmeldung)</span><input type="email" value={form.email ?? ''} onChange={set('email')} /></label>
        <label className="field"><span>Erste Rolle (firmenweit)</span>
          <select value={form.role} onChange={(e) => setForm({ ...form, role: e.target.value, employmentType: ['skilled_worker', 'helper', 'foreman'].includes(e.target.value) ? 'wage_earner' : 'salaried' })}>
            {ROLES.map((r) => <option key={r} value={r}>{roleText(r)}</option>)}
          </select>
        </label>
        <label className="field"><span>Beschäftigung</span>
          <select value={form.employmentType} onChange={set('employmentType')}>
            <option value="wage_earner">gewerblich</option><option value="salaried">angestellt</option><option value="apprentice">Azubi</option>
          </select>
        </label>
        <Button color="blue" disabled={!ready} onClick={() => onCreate({ ...form, email: form.email?.trim() || null })}>Anlegen</Button>
      </div>
    </section>
  );
}

// ------------------------------------------------------------------ protocol as text

const EVENT_TEXT: Record<string, string> = {
  signed_in: 'angemeldet', sign_in_failed: 'Anmeldung fehlgeschlagen', second_factor_failed: 'falscher Code (2. Faktor)',
  second_factor_set_up: '2. Faktor eingerichtet', signed_out: 'abgemeldet', session_ended: 'Office-Sitzung beendet',
};
const SCOPE_TEXT: Record<string, string> = { all: '● alle', own_sites: '◐ eigene Baustellen', self: '○ nur selbst', none: '– nicht erlaubt' };

/** One protocol entry in German; the API delivers table, action and changed fields */
export function logText(e: LogEntry): string {
  const field = (name: string) => e.changes.find((c) => c.field === name);
  const whom = e.subject && e.subject !== e.actor ? `: ${e.subject}` : '';
  const channel = e.channel === 'office' ? ' (Office)' : e.channel === 'mobile' ? ' (Handy)' : '';
  if (e.action === 'SIGN_IN') {
    const reason = field('reason')?.new === 'revoked' ? ' durch den Administrator' : '';
    return `${EVENT_TEXT[e.event ?? ''] ?? e.event ?? 'Anmeldung'}${reason}${channel}${whom}`;
  }
  const set = (name: string) => e.action === 'UPDATE' && field(name)?.new != null && field(name)?.old == null;
  switch (e.table) {
    case 'account': {
      if (e.action === 'INSERT') return `Zugang angelegt${whom}`;
      const status = field('status');
      if (status) return `Zugang ${ACCESS_TEXT[status.old ?? ''] ?? status.old} → ${ACCESS_TEXT[status.new ?? ''] ?? status.new}${whom}`;
      if (field('password_hash')) return `Passwort geändert${whom}`;
      if (field('email')) return `E-Mail geändert${whom}`;
      return `Zugang geändert (${e.changes.map((c) => c.field).join(', ')})${whom}`;
    }
    case 'person': return `${e.action === 'INSERT' ? 'Person angelegt' : 'Person geändert'}${whom}`;
    case 'person_role': {
      const role = field('role')?.new ?? field('role')?.old;
      if (e.action === 'INSERT') return `Rolle vergeben: ${role ? roleText(role) : ''}${whom}`;
      if (field('valid_to')?.new) return `Rolle beendet${whom}`;
      return `Rolle geändert${whom}`;
    }
    case 'device': return `${e.action === 'INSERT' ? 'Handy angemeldet' : field('status')?.new === 'signed_out' ? 'Handy abgemeldet' : 'Handy geändert'}${whom}`;
    case 'invitation': return `${e.action === 'INSERT' ? 'Brief erstellt' : set('used_at') ? 'Brief eingelöst' : set('revoked_at') ? 'Brief ungültig' : 'Brief geändert'}${whom}`;
    case 'second_factor': return `${e.action === 'INSERT' ? '2. Faktor begonnen' : set('removed_at') ? '2. Faktor entfernt' : set('confirmed_at') ? '2. Faktor bestätigt' : '2. Faktor geändert'}${whom}`;
    case 'recovery_code': return `${e.action === 'INSERT' ? 'Wiederherstellungscode erstellt' : set('used_at') ? 'Wiederherstellungscode benutzt' : 'Wiederherstellungscode ungültig'}${whom}`;
    case 'role_permission': {
      const scope = field('scope');
      return `Recht geändert${whom}: ${SCOPE_TEXT[scope?.old ?? ''] ?? scope?.old} → ${SCOPE_TEXT[scope?.new ?? ''] ?? scope?.new}`;
    }
    default: return `${e.table} ${e.action}${whom}`;
  }
}

// ------------------------------------------------------------------ rights per role

const SCOPE_SHORT: Record<Scope, string> = { all: '●', own_sites: '◐', self: '○', none: '–' };

export function AdminRights() {
  const [toast, show] = useToast();
  const run = useAdminCall(show);
  const [matrix, setMatrix] = useState<RightsMatrix | null>(null);
  useEffect(() => { void run(adminApi.rights()).then((m) => { if (m) setMatrix(m); }); }, [run]);

  return (
    <OfficePage title="Benutzer und Rollen" path="Administrator › Rechte je Rolle"
      bar={<>
        <span className="quiet">● alle · ◐ nur eigene Baustellen · ○ nur selbst · – nicht erlaubt</span>
        <span className="push" />
        <InfoButton title="Erklärung Rechte je Rolle">
          <span>Rechte gibt es nur je Rolle, nicht je Person. Eine Person mit mehreren Rollen bekommt den weitesten Bereich.</span>
          <span>Eine Änderung gilt ab der nächsten Anfrage, auch für alle, die gerade angemeldet sind, und steht im Protokoll.</span>
          <span>Die Rolle Administrator behält „Office benutzen“ und „Benutzer und Rollen verwalten“.</span>
          <span>Die Startwerte stehen in docs/rights.md.</span>
        </InfoButton>
      </>}>
      {toast}
      {!matrix ? <p className="quiet" role="status">Einen Moment …</p> : (
        <div className="ctable-wrap">
          <table className="ctable rights">
            <thead><tr><th>Recht</th>{matrix.roles.map((r) => <th key={r.key} title={r.label} className="center">{r.short}</th>)}</tr></thead>
            <tbody>
              {matrix.permissions.map((p) => (
                <tr key={p.key}>
                  <td className="short" title={`${p.label} (${p.key})`}>{p.label}</td>
                  {matrix.roles.map((r) => {
                    const scope = p.scopes[r.key] ?? 'none';
                    return (
                      <td key={r.key} className={`center scope-${scope}`}>
                        <select aria-label={`${p.label} für ${r.label}`} value={scope} onChange={async (e) => {
                          const next = await run(adminApi.changeRight(r.key, p.key, e.target.value as Scope));
                          if (next) { setMatrix(next); show(`${r.label}: ${p.label} → ${SCOPE_TEXT[e.target.value]}`); }
                        }}>
                          {(Object.keys(SCOPE_SHORT) as Scope[]).map((s) => <option key={s} value={s}>{SCOPE_SHORT[s]}</option>)}
                        </select>
                      </td>
                    );
                  })}
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}
    </OfficePage>
  );
}
