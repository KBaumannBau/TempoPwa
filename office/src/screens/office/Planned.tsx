// Placeholder for office pages that are not built yet: the frame, the menu and the rights work already; the page
// says in which phase it comes (docs/roadmap.md, docs/porting-status.md).

import { useLocation } from 'react-router';
import { OfficePage } from '../../components/OfficePage';
import { NAV } from '../../navigation';

export function Planned() {
  const { pathname } = useLocation();
  const item = NAV.find((i) => i.path === pathname);
  const main = item?.tabOf ? NAV.find((i) => i.path === item.tabOf) : undefined;
  const title = main ? main.text : item?.text ?? 'Seite';
  return (
    <OfficePage title={title} bar={main || NAV.some((i) => i.tabOf === pathname) ? <span className="quiet">Noch ohne Filter</span> : undefined}>
      <section className="office-card">
        <h2>{item?.tabOf ? item.text : 'Kommt noch'}</h2>
        <p className="text">Diese Seite wird gerade aus der Demo übernommen und kommt mit {item?.phase ?? 'einer späteren Phase'}. Menü und Rechte gelten schon.</p>
      </section>
    </OfficePage>
  );
}

/** Signed in with office.use but no page yet (e.g. accounting): say so instead of an empty menu */
export function NoPages() {
  return (
    <OfficePage title="Willkommen">
      <section className="office-card">
        <h2>Noch keine Seiten für deine Rolle</h2>
        <p className="text">Für deine Rolle gibt es im Office noch keine Seiten. Sie kommen mit den nächsten Phasen.</p>
      </section>
    </OfficePage>
  );
}
