// Bottom menu and start page per role of the phone app, from TempoVibe (src/components/Rahmen.tsx, punkte/startVon/mehrVon).
// Addresses are English (decision 11.12.2026): /ma/… → /worker/…, /p/… → /site-foreman/…, /b/… → /site-manager/…,
// /nu/… → /subcontractor/…. Which menu a person gets decides the permission app.* from …/auth/me (docs/rights.md),
// not the role name: a site foreman's menu needs app.site_foreman, and so on. Office roles with app.worker (office,
// purchasing, senior site manager) get the worker menu, as in the demo ("Meine Zeit (Stempeln)").
import type { ReactNode } from 'react';
import type { Account } from './auth/account';
import { IconBars, IconCalendar, IconCheck, IconClock, IconDocument, IconHouse, IconMenu, IconPeople } from './components/Icons';

export type MobileArea = 'worker' | 'site_foreman' | 'site_manager' | 'subcontractor';

export type MenuKey =
  | 'clock' | 'schedule' | 'balance' | 'requests' | 'more'
  | 'today' | 'approval' | 'crew' | 'site' | 'my_time' | 'hours' | 'documents';

export interface MenuItem {
  key: MenuKey;
  /** German text, translated with tx (site foreman and site manager stay German) */
  text: string;
  path: string;
  icon: ReactNode;
}

export const MENUS: Record<MobileArea, MenuItem[]> = {
  worker: [
    { key: 'clock', text: 'Stempeln', path: '/worker/today', icon: <IconClock /> },
    { key: 'schedule', text: 'Einteilung', path: '/worker/schedule', icon: <IconCalendar /> },
    { key: 'balance', text: 'Konto', path: '/worker/balance', icon: <IconBars /> },
    { key: 'requests', text: 'Anträge', path: '/worker/requests', icon: <IconDocument /> },
    { key: 'more', text: 'Mehr', path: '/worker/more', icon: <IconMenu /> },
  ],
  site_foreman: [
    { key: 'today', text: 'Heute', path: '/site-foreman/today', icon: <IconHouse /> },
    { key: 'approval', text: 'Freigabe', path: '/site-foreman/approval', icon: <IconCheck /> },
    { key: 'crew', text: 'Kolonne', path: '/site-foreman/crew', icon: <IconPeople /> },
    { key: 'site', text: 'Baustelle', path: '/site-foreman/evaluation', icon: <IconBars /> },
    { key: 'more', text: 'Mehr', path: '/site-foreman/more', icon: <IconMenu /> },
  ],
  site_manager: [
    { key: 'today', text: 'Heute', path: '/site-manager/today', icon: <IconHouse /> },
    { key: 'approval', text: 'Freigabe', path: '/site-manager/approval', icon: <IconCheck /> },
    { key: 'my_time', text: 'Meine Zeit', path: '/site-manager/my-time', icon: <IconClock /> },
    { key: 'site', text: 'Baustellen', path: '/site-manager/sites', icon: <IconBars /> },
    { key: 'more', text: 'Mehr', path: '/site-manager/more', icon: <IconMenu /> },
  ],
  subcontractor: [
    { key: 'today', text: 'Heute', path: '/subcontractor/today', icon: <IconClock /> },
    { key: 'hours', text: 'Stunden', path: '/subcontractor/hours', icon: <IconCalendar /> },
    { key: 'documents', text: 'Nachweise', path: '/subcontractor/documents', icon: <IconDocument /> },
    { key: 'more', text: 'Mehr', path: '/subcontractor/more', icon: <IconMenu /> },
  ],
};

/** Area of the phone app for this person, or null (management and admin work only in the office) */
export function areaOf(account: Pick<Account, 'permissions'>): MobileArea | null {
  const has = (permission: string) => account.permissions[permission] !== undefined;
  if (has('app.site_foreman')) return 'site_foreman';
  if (has('app.site_manager')) return 'site_manager';
  if (has('app.subcontractor')) return 'subcontractor';
  if (has('app.worker')) return 'worker';
  return null;
}

/** Start page after sign-in (TempoVibe startVon) */
export function startPath(account: Pick<Account, 'permissions'>): string {
  const area = areaOf(account);
  return area ? MENUS[area][0]!.path : '/no-pages';
}

/** Page "Mehr" of the area (TempoVibe mehrVon) */
export function morePath(account: Pick<Account, 'permissions'>): string {
  const area = areaOf(account);
  return area ? MENUS[area].find((item) => item.key === 'more')!.path : '/no-pages';
}

/** Menu item of an address, for placeholders and the active item */
export function menuItemOf(path: string): { area: MobileArea; item: MenuItem } | null {
  for (const area of Object.keys(MENUS) as MobileArea[]) {
    const item = MENUS[area].find((i) => i.path === path);
    if (item) return { area, item };
  }
  return null;
}
