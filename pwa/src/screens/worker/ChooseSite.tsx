// Worker: choose the site by hand (TempoVibe screens/ma/Stempeln.tsx, BaustelleWaehlen; M2). All active sites,
// searchable. While working, choosing is the switch of the site (the time until now counts for the old site).
// The reason for a site other than the planned one comes with the assignment (Phase 5).

import { useMemo, useState } from 'react';
import { useNavigate } from 'react-router';
import { useSession } from '../../auth/session';
import { Back, Button, Page, Spacer } from '../../components/Controls';
import { tx } from '../../i18n';
import { calculateDay } from '../../sync/calc';
import { clock, previewEvents, useClock } from '../../sync/clock';

export function ChooseSite() {
  const { session } = useSession();
  const personId = session.state === 'signed_in' ? session.account.personId : '';
  const s = useClock(personId);
  const navigate = useNavigate();
  const [search, setSearch] = useState('');
  const [choice, setChoice] = useState<string>();
  const day = calculateDay(previewEvents(s));
  const working = day.state === 'working';
  const list = useMemo(() => {
    const q = search.trim().toLowerCase();
    return (s.today?.sites ?? []).filter((b) => !q || `${b.costCenter} ${b.street ?? ''} ${b.postalCodeCity ?? ''}`.toLowerCase().includes(q));
  }, [s.today, search]);

  return (
    <Page title={tx('Baustelle wählen')} menu="clock">
      <Back to="/worker/today">{tx('Stempeln')}</Back>
      <h1 className="h1">{working ? tx('Baustelle wechseln') : tx('Baustelle wählen')}</h1>
      <div className="field">
        <label htmlFor="site-search">{tx('Suchen nach Kostenstelle, Straße oder Ort')}</label>
        <input id="site-search" className="input" type="search" value={search} onChange={(e) => setSearch(e.target.value)} placeholder={tx('z. B. 25050 oder Ottobrunn')} />
      </div>
      <ul className="list" aria-label={tx('Baustellen')}>
        {list.map((b) => (
          <li key={b.id}>
            <button type="button" className={`row choose${choice === b.id ? ' chosen' : ''}`} aria-pressed={choice === b.id} onClick={() => setChoice(b.id)}>
              <span className="grow"><span className="bold">{b.costCenter} {b.street}</span><span className="small">{b.postalCodeCity}{b.id === day.siteId ? tx(' · jetzt') : ''}</span></span>
            </button>
          </li>
        ))}
        {list.length === 0 && <li className="row small">{tx('Keine Baustelle gefunden.')}</li>}
      </ul>
      <Spacer />
      <Button disabled={!choice || choice === day.siteId} onClick={() => {
        if (!choice) return;
        if (working) { void clock('switch', { siteId: choice }); navigate('/worker/today'); return; }
        navigate('/worker/today', { state: { siteId: choice } });
      }}>
        {working ? tx('Jetzt Baustelle wechseln') : tx('Diese Baustelle nehmen')}
      </Button>
      {working && <p className="text">{tx('Tippe bei der Abfahrt. Die Zeit bis jetzt zählt für die bisherige Baustelle, ab jetzt für die neue.')}</p>}
    </Page>
  );
}
