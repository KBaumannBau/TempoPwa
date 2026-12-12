// Placeholder for phone pages that are not built yet: frame, menu and start page per role work already; the page is
// replaced chain by chain (docs/porting-status.md, docs/roadmap.md).

import { useLocation } from 'react-router';
import { Notice, Page } from '../components/Controls';
import { tx } from '../i18n';
import { menuItemOf } from '../navigation';

export function Planned({ title }: { title?: string }) {
  const { pathname } = useLocation();
  const found = menuItemOf(pathname);
  const heading = title ?? (found ? tx(found.item.text) : tx('Startseite'));
  return (
    <Page title={heading} menu={found?.item.key ?? 'more'}>
      <h1 className="h1">{heading}</h1>
      <Notice color="blue" title={tx('Kommt noch.')}>{tx('Diese Seite wird gerade aus der Demo übernommen.')}</Notice>
    </Page>
  );
}
