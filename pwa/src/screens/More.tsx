// Page "Mehr" of every area (/worker/more, /site-foreman/more, /site-manager/more, /subcontractor/more) and the page for
// people without phone pages (/no-pages). Interim: it shows the account, the API connection and the two ways out, lock
// (works offline) and sign out (online only). The real "Mehr" of TempoVibe (ID card, help, privacy, security, devices)
// comes with tempo-hm8.1.

import { useState } from 'react';
import { useHealth } from '../api/health';
import { Button, Notice, Page, Spacer } from '../components/Controls';
import { tx } from '../i18n';
import { useOnline } from '../offline/online';
import { useSession } from '../auth/session';

export function More() {
  return <Account menu />;
}

/** Signed in, but the role has no phone pages (management, admin): they work in the office */
export function NoPages() {
  return <Account />;
}

function Account({ menu }: { menu?: boolean }) {
  const { session, lock, signOut } = useSession();
  const health = useHealth();
  const online = useOnline();
  const [message, setMessage] = useState('');

  if (session.state !== 'signed_in') return null;
  const { account, offlineOnly } = session;

  return (
    <Page title={tx('Mehr')} menu={menu ? 'more' : undefined}>
      <div className="headings">
        <span className="subtitle">{tx('Angemeldet als {0}', `${account.firstName} ${account.lastName}`)}</span>
        <h1 className="h1 large">{tx('Hallo {0}!', account.firstName)}</h1>
      </div>
      {!menu && <Notice color="blue">Für deine Rolle gibt es keine Seiten auf dem Handy. Bitte nutze das Office am PC.</Notice>}
      {offlineOnly && <Notice role="status">{tx('Ohne Internet angemeldet. Was du einträgst, geht raus, sobald wieder Netz da ist.')}</Notice>}

      <section className="card pad" aria-live="polite">
        <span className="bold">Verbindung zur API</span>
        {health.kind === 'loading' && <span className="small">Prüfe …</span>}
        {health.kind === 'ok' && (
          <dl>
            <dt>Status</dt><dd data-testid="health-status">{health.health.status}</dd>
            <dt>Datenbank</dt><dd>{health.health.database}</dd>
            <dt>Serverzeit</dt><dd>{new Date(health.health.time).toLocaleString('de-DE')}</dd>
          </dl>
        )}
        {health.kind === 'error' && <span className="small">{online ? `Nicht erreichbar: ${health.text}` : 'Offline, die API ist gerade nicht erreichbar.'}</span>}
      </section>

      <Spacer />
      {message && <Notice color="orange" role="alert">{message}</Notice>}
      <Button color="outline" onClick={() => void lock()}>{tx('App sperren')}</Button>
      <span className="small">{tx('Beim nächsten Öffnen fragt die App wieder nach dem Passwort. Das geht auch ohne Internet.')}</span>
      <Button color="outline" disabled={!online} onClick={() => void signOut().then((m) => m && setMessage(m))}>{tx('Dieses Handy abmelden')}</Button>
      <span className="small">{tx('Abmelden geht nur mit Internet. Danach braucht dieses Handy wieder eine Anmeldung mit Internet.')}</span>
    </Page>
  );
}
