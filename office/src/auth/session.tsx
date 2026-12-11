// Office session for the whole app: asks the server once (GET /api/office/auth/me) and keeps the answer.
// The server decides; the app only shows. Signing in sets the session, signing out or the end of the session clears it.

import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { authApi, rejectionText, unreachableText, type OfficeSession } from './api';

type SessionState =
  | { kind: 'checking' }
  | { kind: 'signed_out'; notice?: string }
  | { kind: 'signed_in'; session: OfficeSession };

interface SessionContextValue {
  state: SessionState;
  signedIn: (session: OfficeSession) => void;
  /** Asks the server again (moves the end of the session); signs out if the session is over */
  refresh: () => Promise<string | undefined>;
  signOut: () => Promise<string | undefined>;
  /** The server said the session is over (e.g. 401 on any call) */
  ended: (notice?: string) => void;
}

const SessionContext = createContext<SessionContextValue | null>(null);

const expiredText = rejectionText({ code: 'office_session_expired' }).text;

export function SessionProvider({ children }: { children: ReactNode }) {
  const [state, setState] = useState<SessionState>({ kind: 'checking' });

  useEffect(() => {
    let active = true;
    void authApi.me().then((r) => {
      if (!active) return;
      if (r.kind === 'ok' && !r.data.secondFactor && !r.data.passwordChangeRequired) setState({ kind: 'signed_in', session: r.data });
      else setState({ kind: 'signed_out', notice: r.kind === 'rejected' && r.rejection.code === 'office_session_expired' ? expiredText : undefined });
    });
    return () => { active = false; };
  }, []);

  const signedIn = useCallback((session: OfficeSession) => setState({ kind: 'signed_in', session }), []);
  const ended = useCallback((notice?: string) => setState({ kind: 'signed_out', notice }), []);

  const refresh = useCallback(async () => {
    const r = await authApi.me();
    if (r.kind === 'ok') { setState({ kind: 'signed_in', session: r.data }); return undefined; }
    if (r.kind === 'rejected') {
      setState({ kind: 'signed_out', notice: r.rejection.code === 'unauthenticated' ? expiredText : rejectionText(r.rejection).text });
      return undefined;
    }
    return unreachableText(r);
  }, []);

  const signOut = useCallback(async () => {
    const r = await authApi.logout();
    if (r.kind === 'unreachable') return unreachableText(r, 'Abmelden geht nur mit Verbindung.');
    setState({ kind: 'signed_out' });
    return undefined;
  }, []);

  const value = useMemo(() => ({ state, signedIn, refresh, signOut, ended }), [state, signedIn, refresh, signOut, ended]);
  return <SessionContext.Provider value={value}>{children}</SessionContext.Provider>;
}

export function useSession(): SessionContextValue {
  const value = useContext(SessionContext);
  if (!value) throw new Error('useSession outside SessionProvider');
  return value;
}
