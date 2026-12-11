import { createBrowserRouter, Navigate, RouterProvider } from 'react-router';
import { Login } from './screens/Login';

// Office app: the PC pages of TempoVibe (#/pc/…), here under /office/.
// Only the sign-in exists so far; the pages per role follow chain by chain (docs/porting-status.md).
const router = createBrowserRouter(
  [
    { path: '/', element: <Login /> },
    { path: '*', element: <Navigate to="/" replace /> },
  ],
  { basename: '/office' },
);

export function App() {
  return <RouterProvider router={router} />;
}
