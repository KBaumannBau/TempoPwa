import type { ReactNode } from 'react';
import { createBrowserRouter, Navigate, Outlet, RouterProvider, useLocation } from 'react-router';
import { SessionProvider, useSession } from './auth/session';
import { NAV, can, startPath } from './navigation';
import { Login } from './screens/Login';
import { Admin, AdminRights } from './screens/office/Admin';
import { SiteForemanOverview, SiteManagerOverview } from './screens/office/Overview';
import { NoPages, Planned } from './screens/office/Planned';
import { Sites, SitesArchive } from './screens/office/Sites';
import { Staff } from './screens/office/Staff';

// Office app: the PC pages of TempoVibe (#/pc/…), here under /office/ with English addresses (navigation.ts).
// Pages that are not built yet show where they come (Planned); they are replaced chain by chain
// (docs/porting-status.md).

/** Pages: the built ones replace Planned here */
const PAGES: Partial<Record<string, ReactNode>> = {
  '/admin': <Admin />,
  '/admin/rights': <AdminRights />,
  '/site-foreman': <SiteForemanOverview />,
  '/site-manager': <SiteManagerOverview />,
  '/staff': <Staff />,
  '/sites': <Sites />,
  '/sites/archive': <SitesArchive />,
};

/** Signed in at the office and the role may see the page; otherwise sign-in or the own start page */
function Protected() {
  const { state } = useSession();
  const { pathname } = useLocation();
  if (state.kind === 'checking') return <p className="text" role="status" style={{ padding: 24 }}>Einen Moment …</p>;
  if (state.kind === 'signed_out') return <Navigate to="/" replace />;
  const { account } = state.session;
  const item = NAV.find((i) => i.path === pathname);
  if (item && !can(account, item.permission)) return <Navigate to={startPath(account)} replace />;
  return <Outlet />;
}

const router = createBrowserRouter(
  [
    { path: '/', element: <Login /> },
    {
      element: <Protected />,
      children: [
        ...NAV.map((item) => ({ path: item.path, element: PAGES[item.path] ?? <Planned /> })),
        { path: '/no-pages', element: <NoPages /> },
      ],
    },
    { path: '*', element: <Navigate to="/" replace /> },
  ],
  { basename: '/office' },
);

export function App() {
  return (
    <SessionProvider>
      <RouterProvider router={router} />
    </SessionProvider>
  );
}
