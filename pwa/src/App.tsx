import type { ReactNode } from 'react';
import { createBrowserRouter, Navigate, RouterProvider } from 'react-router';
import { SessionProvider } from './auth/session';
import { Layout } from './components/Layout';
import { tx } from './i18n';
import { MENUS } from './navigation';
import { Login } from './screens/Login';
import { More, NoPages } from './screens/More';
import { Planned } from './screens/Planned';
import { Registration } from './screens/Registration';
import { SignedIn, Start } from './screens/Start';
import { ChooseSite } from './screens/worker/ChooseSite';
import { Today } from './screens/worker/Today';

// Routes as in TempoVibe (src/App.tsx), with real, English paths instead of hash routing (navigation.tsx).
// Screens are added chain by chain and replace Planned here, status: docs/porting-status.md.
const BUILT: Record<string, ReactNode> = {
  '/worker/today': <Today />,
  '/worker/more': <More />,
  '/site-foreman/more': <More />,
  '/site-manager/more': <More />,
  '/subcontractor/more': <More />,
};

const rolePages = Object.values(MENUS).flat().map((item) => ({ path: item.path, element: BUILT[item.path] ?? <Planned /> }));

const router = createBrowserRouter([
  {
    element: <Layout />,
    children: [
      { path: '/', element: <Login /> },
      { path: '/registration', element: <Registration /> },
      // Help is reachable before sign-in too (question mark in the header); comes with tempo-hm8.1
      { path: '/help', element: <Planned title={tx('Hilfe')} /> },
      {
        element: <SignedIn />,
        children: [
          { path: '/home', element: <Start /> },
          { path: '/no-pages', element: <NoPages /> },
          ...rolePages,
          { path: '/worker/site', element: <ChooseSite /> },
        ],
      },
      { path: '*', element: <Navigate to="/" replace /> },
    ],
  },
]);

export function App() {
  return (
    <SessionProvider>
      <RouterProvider router={router} />
    </SessionProvider>
  );
}
