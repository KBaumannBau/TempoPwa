// Routing helpers of the signed-in app: the guard for all pages of a role and the start page after sign-in.

import { Navigate, Outlet } from 'react-router';
import { useSession } from '../auth/session';
import { Loading } from '../components/Controls';
import { languageChangesAt, tx } from '../i18n';
import { startPath } from '../navigation';

/** Pages that need a signed-in person; otherwise to the sign-in */
export function SignedIn() {
  const { session } = useSession();
  if (session.state === 'checking') return <Loading text={tx('Einen Moment …')} />;
  if (session.state !== 'signed_in') return <Navigate to="/" replace />;
  return <Outlet />;
}

/**
 * /home: start page of the role (TempoVibe startVon). Site foreman and site manager pages are German only, the language
 * is fixed when the page loads; if the start page runs in another language, it is loaded anew.
 */
export function Start() {
  const { session } = useSession();
  if (session.state === 'checking') return <Loading text={tx('Einen Moment …')} />;
  if (session.state !== 'signed_in') return <Navigate to="/" replace />;
  const target = startPath(session.account);
  if (languageChangesAt(target)) {
    location.replace(target);
    return null;
  }
  return <Navigate to={target} replace />;
}
