// Sign-in at the PC for office, site management, purchasing, management and admin.
// Model: TempoVibe src/screens/pc/Login.tsx (PcLogin). The demo buttons ("Demo – anmelden als …") are demo only
// and not taken over. The server decides and locks after 5 failed attempts (LoginThrottle).
//
// Open (docs/porting-status.md): sign-in with the e-mail address, second factor, reset link by e-mail,
// automatic sign-out after inactivity, start page per role.

import { useEffect, useId, useState, type FormEvent } from 'react';
import { Logo } from '../components/Logo';
import { Footer } from '../components/Footer';
import { authApi, rejectionText, roleText, type Account } from '../auth/api';

type State =
  | { kind: 'checking' }
  | { kind: 'signed_out' }
  | { kind: 'signed_in'; account: Account };

export function Login() {
  const [state, setState] = useState<State>({ kind: 'checking' });
  useEffect(() => { document.title = 'Anmelden · Tempo Office'; }, []);

  // Already signed in on this computer?
  useEffect(() => {
    let active = true;
    void authApi.me().then((r) => active && setState(r.kind === 'ok' ? { kind: 'signed_in', account: r.data } : { kind: 'signed_out' }));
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
        {state.kind === 'signed_out' && <LoginForm onSignedIn={(account) => setState({ kind: 'signed_in', account })} />}
        {state.kind === 'signed_in' && <SignedIn account={state.account} onSignedOut={() => setState({ kind: 'signed_out' })} />}
        <Footer />
      </main>
    </div>
  );
}

function LoginForm({ onSignedIn }: { onSignedIn: (account: Account) => void }) {
  const passwordId = useId();
  const [username, setUsername] = useState('');
  const [password, setPassword] = useState('');
  const [visible, setVisible] = useState(false);
  const [message, setMessage] = useState('');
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
        if (result.data.passwordChangeRequired) {
          setMessage('Mit dem Einmal-Passwort aus dem Brief geht die erste Anmeldung nur in der App auf dem Handy. Dort legst du dein eigenes Passwort fest, danach geht es auch hier.');
          setPassword('');
        } else onSignedIn(result.data.account);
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

function SignedIn({ account, onSignedOut }: { account: Account; onSignedOut: () => void }) {
  const [message, setMessage] = useState('');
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
