// Sign-in at the PC for office, site management, purchasing, management and admin.
// Model: TempoVibe src/screens/pc/Login.tsx (PcLogin). The demo buttons ("Demo – anmelden als …") are demo only
// and not taken over. The server decides and locks after 5 failed attempts (LoginThrottle).
//
// Office session (ADR 0005): e-mail address and the same password as on the phone, then the code of an authenticator
// app (second factor, set up at the first office sign-in with QR code and 10 recovery codes). The phone stays signed in;
// the server ends the session after 30 minutes without a request, the page warns 2 minutes before.
// The first sign-in with the one-time password from the letter works here as in the app (for office roles): own
// password, then the second factor. The phone is linked later when the person signs in there with the new password.
// After the sign-in the start page of the role opens (navigation.ts). Open: reset link by e-mail.

import { useEffect, useId, useState, type FormEvent } from 'react';
import { Navigate } from 'react-router';
import { Logo } from '../components/Logo';
import { Footer } from '../components/Footer';
import { authApi, rejectionText, unreachableText, type Account, type OfficeSession, type SecondFactorSetup } from '../auth/api';
import { useSession } from '../auth/session';
import { startPath } from '../navigation';

type Step =
  | { kind: 'form' }
  | { kind: 'password_change_required'; account: Account; oneTimePassword: string }
  | { kind: 'second_factor'; account: Account; setup: SecondFactorSetup | null }
  | { kind: 'recovery_codes'; session: OfficeSession; codes: string[] };

export function Login() {
  const { state, signedIn } = useSession();
  const [step, setStep] = useState<Step>({ kind: 'form' });
  const [notice, setNotice] = useState<string>();
  useEffect(() => { document.title = 'Anmelden · Tempo Office'; }, []);

  // Next step from an answer of login, password or code: own password, second factor, recovery codes or session
  const next = (session: OfficeSession, oneTimePassword = '') => {
    if (session.passwordChangeRequired) setStep({ kind: 'password_change_required', account: session.account, oneTimePassword });
    else if (session.secondFactor) setStep({ kind: 'second_factor', account: session.account, setup: session.secondFactorSetup });
    else if (session.recoveryCodes?.length) setStep({ kind: 'recovery_codes', session, codes: session.recoveryCodes });
    else signedIn(session);
  };
  const restart = (text?: string) => { setNotice(text); setStep({ kind: 'form' }); };

  // Signed in (also from an earlier visit): straight to the start page of the role
  if (state.kind === 'signed_in' && step.kind !== 'recovery_codes') return <Navigate to={startPath(state.session.account)} replace />;

  return (
    <div className="login">
      <aside>
        <Logo />
        <span className="title" style={{ fontWeight: 800, fontSize: 32, color: 'var(--white)', marginTop: 'auto' }}>Tempo Office</span>
        <span style={{ fontSize: 18, lineHeight: 1.4, marginBottom: 'auto' }}>Zeiten, Personal und Baustellen im Blick.</span>
      </aside>
      <main>
        {state.kind === 'checking' && <section className="card"><p className="text" role="status">Einen Moment …</p></section>}
        {state.kind === 'signed_out' && step.kind === 'form' && (
          <LoginForm key={notice ?? state.notice ?? ''} notice={notice ?? state.notice} onAnswer={next} />
        )}
        {step.kind === 'password_change_required' && (
          <OwnPassword account={step.account} oneTimePassword={step.oneTimePassword} onAnswer={(session) => next(session)} onRestart={restart} />
        )}
        {step.kind === 'second_factor' && (
          <SecondFactor account={step.account} setup={step.setup} onAnswer={(session) => next(session)} onRestart={restart} />
        )}
        {step.kind === 'recovery_codes' && <RecoveryCodes codes={step.codes} onDone={() => { signedIn(step.session); setStep({ kind: 'form' }); }} />}
        <Footer />
      </main>
    </div>
  );
}

function LoginForm({ notice, onAnswer }: {
  notice?: string;
  onAnswer: (session: OfficeSession, password: string) => void;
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
    if (!username.trim()) return setMessage('Bitte die E-Mail-Adresse eintragen.');
    if (!password) return setMessage('Bitte das Passwort eintragen.');
    setBusy(true);
    setMessage('');
    try {
      const result = await authApi.login(username, password);
      if (result.kind === 'ok') onAnswer(result.data, password);
      else if (result.kind === 'rejected') {
        const { text, blocked: isBlocked } = rejectionText(result.rejection, result.requestId);
        setMessage(text);
        setBlocked(!!isBlocked);
        setPassword('');
      } else setMessage(unreachableText(result));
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
      <label className="field"><span>E-Mail</span>
        <input type="email" autoComplete="username" autoCapitalize="off" autoCorrect="off" spellCheck={false} value={username} disabled={busy}
          onChange={(e) => { setUsername(e.target.value); setMessage(''); setBlocked(false); }} placeholder="vorname.nachname@…" />
      </label>
      <span className="text" style={{ fontSize: 14 }}>Erste Anmeldung mit dem Brief: Personalnummer und Einmal-Passwort.</span>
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

function OwnPassword({ account, oneTimePassword, onAnswer, onRestart }: {
  account: Account;
  oneTimePassword: string;
  onAnswer: (session: OfficeSession) => void;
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
      if (result.kind === 'ok') onAnswer(result.data);
      else if (result.kind === 'rejected') {
        const code = result.rejection.code;
        if (code === 'registration_expired' || code === 'one_time_password_expired' || code === 'account_locked') onRestart(rejectionText(result.rejection).text);
        else setMessage(rejectionText(result.rejection, result.requestId).text);
      } else setMessage(unreachableText(result));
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

/** Second factor: set up the authenticator app (QR code) at the first office sign-in, otherwise enter its code. */
function SecondFactor({ account, setup, onAnswer, onRestart }: {
  account: Account;
  setup: SecondFactorSetup | null;
  onAnswer: (session: OfficeSession) => void;
  onRestart: (notice?: string) => void;
}) {
  const codeId = useId();
  const [code, setCode] = useState('');
  const [message, setMessage] = useState('');
  const [blocked, setBlocked] = useState(false);
  const [busy, setBusy] = useState(false);
  const [recovery, setRecovery] = useState(false);

  const submit = async (event: FormEvent) => {
    event.preventDefault();
    if (busy || blocked) return;
    if (!code.trim()) return setMessage(recovery ? 'Bitte einen Wiederherstellungscode eintragen.' : 'Bitte den 6-stelligen Code aus der App eintragen.');
    setBusy(true);
    setMessage('');
    try {
      const result = await authApi.secondFactor(code.trim());
      if (result.kind === 'ok') onAnswer(result.data);
      else if (result.kind === 'rejected') {
        if (result.rejection.code === 'second_factor_expired' || result.rejection.code === 'account_locked') return onRestart(rejectionText(result.rejection).text);
        const { text, blocked: isBlocked } = rejectionText(result.rejection, result.requestId);
        setMessage(text);
        setBlocked(!!isBlocked);
        setCode('');
      } else setMessage(unreachableText(result));
    } finally {
      setBusy(false);
    }
  };

  return (
    <form className="card" aria-labelledby="second-factor-h" onSubmit={(e) => void submit(e)} noValidate>
      <h1 id="second-factor-h" className="title" style={{ margin: 0, fontSize: 28 }}>{setup ? 'Zweiten Faktor einrichten' : 'Code eingeben'}</h1>
      {setup ? (
        <>
          <p className="text">Hallo {account.firstName}, für das Office brauchst du zusätzlich zum Passwort einen Code aus einer Authenticator-App auf deinem Handy (z. B. Microsoft Authenticator oder Google Authenticator).</p>
          <ol className="text" style={{ margin: 0, paddingLeft: 20, lineHeight: 1.5 }}>
            <li>App öffnen und ein neues Konto hinzufügen.</li>
            <li>Diesen QR-Code scannen.</li>
            <li>Den 6-stelligen Code aus der App unten eintragen.</li>
          </ol>
          <img src={`data:image/svg+xml;utf8,${encodeURIComponent(setup.qrCodeSvg)}`} alt="QR-Code für die Authenticator-App" width={200} height={200} style={{ alignSelf: 'center', background: 'var(--white)', borderRadius: 8 }} />
          <span className="text" style={{ fontSize: 14 }}>Scannen geht nicht? Schlüssel von Hand eintragen: <strong style={{ fontFamily: 'monospace', letterSpacing: 1 }}>{setup.secret}</strong></span>
        </>
      ) : (
        <p className="text">{recovery ? 'Gib einen deiner Wiederherstellungscodes ein. Jeder Code gilt nur einmal.' : 'Öffne die Authenticator-App auf deinem Handy und gib den 6-stelligen Code für Tempo ein.'}</p>
      )}
      <div className="field"><label htmlFor={codeId}>{recovery ? 'Wiederherstellungscode' : 'Code aus der App'}</label>
        <input id={codeId} className="input" autoComplete="one-time-code" inputMode={recovery ? 'text' : 'numeric'} autoCapitalize="characters" spellCheck={false}
          maxLength={recovery ? 11 : 7} value={code} disabled={busy || blocked} autoFocus
          onChange={(e) => { setCode(e.target.value); setMessage(''); }} placeholder={recovery ? 'XXXXX-XXXXX' : '123456'} />
      </div>
      {message && <div role="alert" className="message red">{message}</div>}
      <div className="button-row between">
        {setup
          ? <button type="button" className="link" onClick={() => onRestart()}>‹ Zurück zur Anmeldung</button>
          : <button type="button" className="link" onClick={() => { setRecovery(!recovery); setCode(''); setMessage(''); }}>{recovery ? 'Code aus der App eingeben' : 'Handy verloren? Wiederherstellungscode'}</button>}
        <button type="submit" className="pk blue" aria-disabled={busy || blocked ? 'true' : undefined}>{busy ? 'Einen Moment …' : setup ? 'Einrichten' : 'Anmelden'}</button>
      </div>
    </form>
  );
}

/** Shown once right after setting up the second factor */
function RecoveryCodes({ codes, onDone }: { codes: string[]; onDone: () => void }) {
  const [saved, setSaved] = useState(false);
  const download = () => {
    const blob = new Blob([`Tempo Office – Wiederherstellungscodes\r\nJeder Code gilt nur einmal.\r\n\r\n${codes.join('\r\n')}\r\n`], { type: 'text/plain' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'tempo-wiederherstellungscodes.txt';
    link.click();
    URL.revokeObjectURL(link.href);
  };
  return (
    <section className="card" aria-labelledby="recovery-h">
      <h1 id="recovery-h" className="title" style={{ margin: 0, fontSize: 28 }}>Wiederherstellungscodes</h1>
      <p className="text">Der zweite Faktor ist eingerichtet. Wenn du dein Handy verlierst, meldest du dich mit einem dieser Codes an. Jeder Code gilt nur einmal. Bewahre sie sicher auf, sie werden nur jetzt angezeigt.</p>
      <ul style={{ margin: 0, padding: 0, listStyle: 'none', display: 'grid', gridTemplateColumns: 'repeat(2, 1fr)', gap: 6, fontFamily: 'monospace', fontSize: 17 }}>
        {codes.map((c) => <li key={c}>{c}</li>)}
      </ul>
      <label style={{ display: 'flex', gap: 8, alignItems: 'center' }}>
        <input type="checkbox" checked={saved} onChange={(e) => setSaved(e.target.checked)} /> <span className="text">Ich habe die Codes sicher aufbewahrt.</span>
      </label>
      <div className="button-row between">
        <button type="button" className="pk" onClick={download}>Als Datei speichern</button>
        <button type="button" className="pk blue" aria-disabled={saved ? undefined : 'true'} onClick={() => { if (saved) onDone(); }}>Weiter</button>
      </div>
    </section>
  );
}
