// Sign-in at the PC for office, site management, purchasing, management and admin.
// Model: TempoVibe src/screens/pc/Login.tsx (PcLogin). The demo buttons ("Demo – anmelden als …") are demo only
// and not taken over. The server decides and locks after 5 failed attempts (LoginThrottle).
//
// Office session (ADR 0005): same password as on the phone, the phone stays signed in; the server ends the session
// after 30 minutes without a request. The first sign-in with the one-time password from the letter works here as in
// the app (for office roles): the own password comes first, then the session starts. The phone is linked later when
// the person signs in there with the new password. Open: sign-in with the e-mail address, second factor, reset link by e-mail,
// start page per role.

import { useEffect, useId, useState, type FormEvent } from 'react';
import { Logo } from '../components/Logo';
import { Footer } from '../components/Footer';
import { authApi, rejectionText, roleText, type Account, type OfficeSession } from '../auth/api';

type State =
  | { kind: 'checking' }
  | { kind: 'signed_out'; notice?: string }
  | { kind: 'password_change_required'; account: Account; oneTimePassword: string }
  | { kind: 'signed_in'; session: OfficeSession };

export function Login() {
  const [state, setState] = useState<State>({ kind: 'checking' });
  useEffect(() => { document.title = 'Anmelden · Tempo Office'; }, []);

  // Already signed in on this computer?
  useEffect(() => {
    let active = true;
    void authApi.me().then((r) => {
      if (!active) return;
      if (r.kind === 'ok') setState({ kind: 'signed_in', session: r.data });
      else setState({ kind: 'signed_out', notice: r.kind === 'rejected' && r.rejection.code === 'office_session_expired' ? rejectionText(r.rejection).text : undefined });
    });
    return () => { active = false; };
  }, []);

  return (
    <div className="login">
      <aside>
        <Logo />
        <span className="title" style={{ fontWeight: 800, fontSize: 32, color: 'var(--white)', marginTop: 'auto' }}>Tempo Office</span>
        <span style={{ fontSize: 18, lineHeight: 1.4, marginBottom: 'auto' }}>Zeiten, Personal und Baustellen im Blick.</span>
      </aside>
      <main>
        {state.kind === 'checking' && <section className="card"><p className="text" role="status">Einen Moment …</p></section>}
        {state.kind === 'signed_out' && (
          <LoginForm notice={state.notice}
            onSignedIn={(session) => setState({ kind: 'signed_in', session })}
            onPasswordChangeRequired={(account, oneTimePassword) => setState({ kind: 'password_change_required', account, oneTimePassword })} />
        )}
        {state.kind === 'password_change_required' && (
          <OwnPassword account={state.account} oneTimePassword={state.oneTimePassword}
            onSignedIn={(session) => setState({ kind: 'signed_in', session })}
            onRestart={(notice) => setState({ kind: 'signed_out', notice })} />
        )}
        {state.kind === 'signed_in' && <SignedIn session={state.session} onSignedOut={(notice) => setState({ kind: 'signed_out', notice })} />}
        <Footer />
      </main>
    </div>
  );
}

function LoginForm({ notice, onSignedIn, onPasswordChangeRequired }: {
  notice?: string;
  onSignedIn: (session: OfficeSession) => void;
  onPasswordChangeRequired: (account: Account, oneTimePassword: string) => void;
}) {
  const passwordId = useId();
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [visible, setVisible] = useState(false);
  const [message, setMessage] = useState(notice ?? '');
  const [blocked, setBlocked] = useState(false);
  const [busy, setBusy] = useState(false);
  const [forgotten, setForgotten] = useState(false);

  const submit = async (event: FormEvent) => {
    event.preventDefault();
    if (blocked || busy) return;
    if (!username.trim()) return setMessage('Bitte den Benutzernamen eintragen.');
    if (!password) return setMessage('Bitte das Passwort eintragen.');
    setBusy(true);
    setMessage('');
    try {
      const result = await authApi.login(username, password);
      if (result.kind === 'ok') {
        if (result.data.passwordChangeRequired) onPasswordChangeRequired(result.data.account, password);
        else onSignedIn(result.data);
      } else if (result.kind === 'rejected') {
        const { text, blocked: isBlocked } = rejectionText(result.rejection);
        setMessage(text);
        setBlocked(!!isBlocked);
        setPassword('');
      } else setMessage('Der Server ist nicht erreichbar. Bitte die Verbindung prüfen und gleich noch einmal versuchen.');
    } finally {
      setBusy(false);
    }
  };

  if (forgotten) {
    return (
      <section className="card" aria-labelledby="forgotten-h">
        <h1 id="forgotten-h" className="title" style={{ margin: 0, fontSize: 28 }}>Passwort vergessen</h1>
        <p className="text">Ein neues Passwort legt der Administrator für dich fest. Ein Link per E-Mail zum Selbst-Zurücksetzen kommt später.</p>
        <div className="button-row">
          <button type="button" className="pk" onClick={() => setForgotten(false)}>‹ Zurück zur Anmeldung</button>
        </div>
      </section>
    );
  }

  return (
    <form className="card" aria-labelledby="login-h" onSubmit={(e) => void submit(e)} noValidate>
      <h1 id="login-h" className="title" style={{ margin: 0, fontSize: 28 }}>Anmelden</h1>
      <label className="field"><span>Benutzername</span>
        <input autoComplete="username" autoCapitalize="off" autoCorrect="off" spellCheck={false} value={username} disabled={busy}
          onChange={(e) => { setUsername(e.target.value); setMessage(''); setBlocked(false); }} placeholder="z. B. Personalnummer" />
      </label>
      <div className="field"><label htmlFor={passwordId}>Passwort</label>
        <div style={{ display: 'flex', gap: 8 }}>
          <input id={passwordId} className="input grow" type={visible ? 'text' : 'password'} autoComplete="current-password" value={password} disabled={busy || blocked}
            onChange={(e) => { setPassword(e.target.value); setMessage(''); }} />
          <button type="button" className="pk" aria-pressed={visible} onClick={() => setVisible(!visible)}>{visible ? 'verbergen' : 'anzeigen'}</button>
        </div>
      </div>
      {message && <div role="alert" className="message red">{message}</div>}
      <div className="button-row between">
        <button type="button" className="link" onClick={() => { setForgotten(true); setMessage(''); }}>Passwort vergessen?</button>
        <button type="submit" className="pk blue" aria-disabled={blocked || busy ? 'true' : undefined}>{busy ? 'Einen Moment …' : 'Anmelden'}</button>
      </div>
    </form>
  );
}

/** Same rules as the server (PasswordPolicy) as a preview; the server decides. */
function passwordViolation(password: string, forbidden: string[]): string | undefined {
  if (password.length < 8) return 'Mindestens 8 Zeichen.';
  if (!/\p{L}/u.test(password) || !/\d/.test(password)) return 'Mindestens ein Buchstabe und eine Ziffer.';
  const normalize = (v: string) => v.trim().replace(/[\s-]/g, '').toUpperCase();
  if (forbidden.some((v) => v && normalize(v) === normalize(password))) return 'Bitte ein neues Passwort wählen, nicht das aus dem Brief oder das bisherige.';
  return undefined;
}

function OwnPassword({ account, oneTimePassword, onSignedIn, onRestart }: {
  account: Account;
  oneTimePassword: string;
  onSignedIn: (session: OfficeSession) => void;
  onRestart: (notice?: string) => void;
}) {
  const firstId = useId();
  const secondId = useId();
  const [first, setFirst] = useState('');
  const [second, setSecond] = useState('');
  const [visible, setVisible] = useState(false);
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  const submit = async (event: FormEvent) => {
    event.preventDefault();
    if (busy) return;
    const violation = passwordViolation(first, [oneTimePassword, account.username]);
    if (violation) return setMessage(violation);
    if (first !== second) return setMessage('Die beiden Passwörter sind nicht gleich.');
    setBusy(true);
    setMessage('');
    try {
      const result = await authApi.setPassword(first);
      if (result.kind === 'ok') onSignedIn(result.data);
      else if (result.kind === 'rejected') {
        const code = result.rejection.code;
        if (code === 'registration_expired' || code === 'one_time_password_expired' || code === 'account_locked') onRestart(rejectionText(result.rejection).text);
        else setMessage(rejectionText(result.rejection).text);
      } else setMessage('Der Server ist nicht erreichbar. Bitte die Verbindung prüfen und gleich noch einmal versuchen.');
    } finally {
      setBusy(false);
    }
  };

  return (
    <form className="card" aria-labelledby="own-password-h" onSubmit={(e) => void submit(e)} noValidate>
      <h1 id="own-password-h" className="title" style={{ margin: 0, fontSize: 28 }}>Eigenes Passwort festlegen</h1>
      <p className="text">Hallo {account.firstName}, das Einmal-Passwort aus dem Brief gilt nur für diese erste Anmeldung. Lege jetzt dein eigenes Passwort fest. Es gilt hier im Office und in der App auf dem Handy.</p>
      <div className="field"><label htmlFor={firstId}>Neues Passwort</label>
        <div style={{ display: 'flex', gap: 8 }}>
          <input id={firstId} className="input grow" type={visible ? 'text' : 'password'} autoComplete="new-password" value={first} disabled={busy}
            onChange={(e) => { setFirst(e.target.value); setMessage(''); }} />
          <button type="button" className="pk" aria-pressed={visible} onClick={() => setVisible(!visible)}>{visible ? 'verbergen' : 'anzeigen'}</button>
        </div>
      </div>
      <div className="field"><label htmlFor={secondId}>Neues Passwort wiederholen</label>
        <input id={secondId} className="input" type={visible ? 'text' : 'password'} autoComplete="new-password" value={second} disabled={busy}
          onChange={(e) => { setSecond(e.target.value); setMessage(''); }} />
      </div>
      <span className="text" style={{ fontSize: 14 }}>Mindestens 8 Zeichen, mit mindestens einem Buchstaben und einer Ziffer. Gib das Passwort niemandem weiter.</span>
      {message && <div role="alert" className="message red">{message}</div>}
      <div className="button-row between">
        <button type="button" className="link" onClick={() => onRestart()}>‹ Zurück zur Anmeldung</button>
        <button type="submit" className="pk blue" aria-disabled={busy ? 'true' : undefined}>{busy ? 'Einen Moment …' : 'Passwort speichern'}</button>
      </div>
    </form>
  );
}

function SignedIn({ session, onSignedOut }: { session: OfficeSession; onSignedOut: (notice?: string) => void }) {
  const { account } = session;
  const [message, setMessage] = useState('');

  // The server ends the session after the idle timeout; at that moment ask it and show the sign-in again.
  // Every request moves the end, so a later endsAt from the server wins.
  useEffect(() => {
    if (!session.endsAt) return;
    const wait = Math.max(0, new Date(session.endsAt).getTime() - Date.now()) + 1000;
    const timer = window.setTimeout(() => {
      void authApi.me().then((r) => {
        if (r.kind === 'rejected') onSignedOut(rejectionText(r.rejection.code === 'unauthenticated' ? { code: 'office_session_expired' } : r.rejection).text);
      });
    }, wait);
    return () => window.clearTimeout(timer);
  }, [session.endsAt, onSignedOut]);

  const signOut = async () => {
    const result = await authApi.logout();
    if (result.kind === 'unreachable') return setMessage('Der Server ist nicht erreichbar. Abmelden geht nur mit Verbindung.');
    onSignedOut();
  };
  return (
    <section className="card" aria-labelledby="signed-in-h">
      <h1 id="signed-in-h" className="title" style={{ margin: 0, fontSize: 28 }}>Angemeldet</h1>
      <p className="text"><strong>{account.firstName} {account.lastName}</strong> · {roleText(account.role)} · Benutzername {account.username}</p>
      <div role="status" className="message blue">Die Seiten für deine Rolle kommen in den nächsten Schritten.</div>
      {message && <div role="alert" className="message red">{message}</div>}
      <div className="button-row">
        <button type="button" className="pk" onClick={() => void signOut()}>Abmelden</button>
      </div>
    </section>
  );
}
