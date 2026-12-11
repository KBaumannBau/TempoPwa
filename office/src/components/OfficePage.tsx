// Frame of every office page (TempoVibe src/components/Pc.tsx, PcSeite): menu on the left per right, content on the
// right. Layout of each page: header (title, on the right ONE main button), below ONE bar (tabs of the page, period,
// filter, search, counters), then the content.

import { useEffect, type ReactNode } from 'react';
import { NavLink, useLocation, useNavigate } from 'react-router';
import { Logo } from './Logo';
import { SessionWarning } from './SessionWarning';
import { roleText } from '../auth/api';
import { useSession } from '../auth/session';
import { NAV_GROUPS, navFor, startPath, type NavItem, type TaskKind } from '../navigation';
import { TaskList, type Task } from './Controls';

/** Open tasks per kind for the counters in the menu; empty until the task API exists (TempoVibe aufgaben.ts) */
const NO_TASKS: Partial<Record<TaskKind, number>> = {};

export function OfficePage({ title, path, action, bar, window: fillWindow, tasks, children }: {
  title: string;
  /** Small line above the title (e.g. "Stand Do., 11.12.2026") */
  path?: string;
  /** The ONE main button on the right of the header */
  action?: ReactNode;
  /** Bar under the header: tabs are added automatically */
  bar?: ReactNode;
  /** Content fills the window, the page itself does not scroll (planning views) */
  window?: boolean;
  /** Work basket on the start page of the role */
  tasks?: Task[];
  children: ReactNode;
}) {
  const { state, signOut } = useSession();
  const location = useLocation();
  const navigate = useNavigate();
  useEffect(() => {
    document.title = `${title} · Tempo Office`;
    window.scrollTo(0, 0);
  }, [title]);
  if (state.kind !== 'signed_in') return null;
  const { account } = state.session;

  const all = navFor(account);
  const entries = all.filter((item) => !item.tabOf);
  const here = all.find((item) => item.path === location.pathname);
  const main = here ? all.find((item) => item.path === (here.tabOf ?? here.path)) : undefined;
  const tabs = main ? [main, ...all.filter((item) => item.tabOf === main.path)] : [];
  const counts = NO_TASKS;
  const toDo = entries.filter((item) => item.counts && (counts[item.counts] ?? 0) > 0);

  const link = (item: NavItem, extra = '') => {
    const n = item.counts ? counts[item.counts] ?? 0 : 0;
    return (
      <NavLink key={extra + item.path} to={item.path} end className={({ isActive }) => `${extra}${isActive || main?.path === item.path ? ' active' : ''}`}>
        <span>{item.text}</span>{n > 0 && <span className="count-badge">{n}</span>}
      </NavLink>
    );
  };
  const tabNav = tabs.length > 1 && (
    <div className="tabs" role="navigation" aria-label="Unterseiten">
      {tabs.map((item) => <NavLink key={item.path} to={item.path} end className={({ isActive }) => (isActive ? 'active' : '')}>{item.tabText ?? item.text}</NavLink>)}
    </div>
  );

  return (
    <div className={`office${fillWindow ? ' office-window' : ''}`}>
      <nav className="office-nav" aria-label="Bereiche">
        <span className="logo"><Logo color="var(--blue)" /></span>
        {toDo.length > 0 && (
          <div className="nav-block nav-todo" role="group" aria-label="Zu erledigen">
            <span className="nav-group">Zu erledigen</span>
            {toDo.map((item) => link(item, 'todo'))}
          </div>
        )}
        {entries.some((item) => !item.group) && <div className="nav-block">{entries.filter((item) => !item.group).map((item) => link(item))}</div>}
        {NAV_GROUPS.map((group) => {
          const list = entries.filter((item) => item.group === group);
          return list.length ? <div key={group} className="nav-block" role="group" aria-label={group}><span className="nav-group">{group}</span>{list.map((item) => link(item))}</div> : null;
        })}
        <div className="who">
          <span><strong>{account.firstName} {account.lastName}</strong><br />{roleText(account.role)}</span>
          <button type="button" onClick={() => void signOut().then((error) => { if (!error) navigate('/', { replace: true }); })}>Abmelden</button>
        </div>
      </nav>
      <main className="office-main">
        <SessionWarning />
        <header className="office-header">
          <div style={{ display: 'flex', flexDirection: 'column', gap: 4 }}>
            {path && <span className="office-path">{path}</span>}
            <h1>{title}</h1>
          </div>
          {action}
        </header>
        {bar ? <div className="bar" role="toolbar" aria-label="Ansicht und Filter">{tabNav}{bar}</div> : tabNav && <div style={{ alignSelf: 'flex-start' }}>{tabNav}</div>}
        {location.pathname === startPath(account) && tasks && <TaskList tasks={tasks} />}
        {children}
      </main>
    </div>
  );
}
