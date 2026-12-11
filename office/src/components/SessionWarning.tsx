// Warning 2 minutes before the office session ends (30 minutes without a request, at most 10 hours; ADR 0005).
// "Angemeldet bleiben" asks the server, which moves the end. At the end the server is asked once more and the
// sign-in comes back.

import { useEffect, useState } from 'react';
import { useSession } from '../auth/session';

const WARN_BEFORE_MS = 2 * 60 * 1000;

export function SessionWarning() {
  const { state, refresh } = useSession();
  const endsAt = state.kind === 'signed_in' ? state.session.endsAt : null;
  const [warning, setWarning] = useState(false);
  const [message, setMessage] = useState('');

  useEffect(() => {
    if (!endsAt) return;
    const end = new Date(endsAt).getTime();
    const untilWarning = end - Date.now() - WARN_BEFORE_MS;
    setWarning(untilWarning <= 0);
    const timers = [
      window.setTimeout(() => setWarning(true), Math.max(0, untilWarning)),
      // At the end: ask the server; a later end (activity in another tab) wins, otherwise back to the sign-in
      window.setTimeout(() => void refresh(), Math.max(0, end - Date.now()) + 1000),
    ];
    return () => timers.forEach((t) => window.clearTimeout(t));
  }, [endsAt, refresh]);

  if (!warning || !endsAt) return null;
  const time = new Date(endsAt).toLocaleTimeString('de', { hour: '2-digit', minute: '2-digit' });
  return (
    <div role="alert" className="message orange" style={{ display: 'flex', gap: 12, alignItems: 'center', justifyContent: 'space-between' }}>
      <span>{message || `Du wirst um ${time} Uhr abgemeldet, weil du länger nicht aktiv warst.`}</span>
      <button type="button" className="pk blue small" onClick={() => void refresh().then((error) => setMessage(error ?? ''))}>Angemeldet bleiben</button>
    </div>
  );
}
