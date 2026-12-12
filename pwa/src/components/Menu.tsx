// Bottom menu of the phone app, from TempoVibe (src/components/Rahmen.tsx, Menue).
// Badges (open approvals) come with the hours chain; the menu already takes them.
import { NavLink } from 'react-router';
import { useSession } from '../auth/session';
import { tx } from '../i18n';
import { areaOf, MENUS, type MenuKey } from '../navigation';

export function Menu({ active, badges = {} }: { active?: MenuKey; badges?: Partial<Record<MenuKey, number>> }) {
  const { session } = useSession();
  if (session.state !== 'signed_in') return null;
  const area = areaOf(session.account);
  if (!area) return null;
  const items = MENUS[area];
  // Worker pages (e.g. clock, PIN) show the own menu of site foreman and site manager
  let target = active;
  if (target && !items.some((item) => item.key === target)) target = target === 'clock' ? 'today' : 'more';
  return (
    <nav className="menu" aria-label={tx('Hauptmenü')} style={{ gridTemplateColumns: `repeat(${items.length}, minmax(0, 1fr))` }}>
      {items.map((item) => {
        const badge = badges[item.key];
        return (
          <NavLink key={item.key} to={item.path} className={item.key === target ? 'active' : ''} aria-current={item.key === target ? 'page' : undefined}>
            <span className="icon">
              {item.icon}
              {badge ? <span className="badge" aria-label={tx('{0} offen', badge)}>{badge}</span> : null}
            </span>
            <span>{tx(item.text)}</span>
          </NavLink>
        );
      })}
    </nav>
  );
}
