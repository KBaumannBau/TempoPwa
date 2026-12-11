import { useEffect, useState } from 'react';

/** Versions of office app, mobile app (both from the build) and API (from /api/health). */
export function Footer() {
  const [apiVersion, setApiVersion] = useState('…');
  useEffect(() => {
    let active = true;
    fetch(`${(import.meta.env.VITE_API_URL ?? '').replace(/\/+$/, '')}/api/health`, { headers: { Accept: 'application/json' }, cache: 'no-store' })
      .then((r) => (r.ok ? (r.json() as Promise<{ version?: string }>) : Promise.reject(new Error())))
      .then((h) => active && setApiVersion(h.version ?? '?'))
      .catch(() => active && setApiVersion('nicht erreichbar'));
    return () => { active = false; };
  }, []);
  return (
    <footer className="footer">
      {/* Office and mobile app share one version (VERSION in the repo root) */}
      <span title="Version der Office-App">Tempo Office {__APP_VERSION__}</span>
      <span aria-hidden="true">|</span>
      <span title="Version der Handy-App">Tempo Mobile {__APP_VERSION__}</span>
      <span aria-hidden="true">|</span>
      <span title="Version der API">Baumann API {apiVersion}</span>
    </footer>
  );
}
