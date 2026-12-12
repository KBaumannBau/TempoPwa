// Phone app: sign-in, start page and menu per role, German-only pages of site foreman and site manager (tempo-gig).
// TempoVibe: tests/klick.spec.ts (start), src/components/Rahmen.tsx (menu per role).
import { expect, test } from '@playwright/test';
import { signInOnPhone, signOutOnPhone, startAt, USERS } from './support';

const menu = (page: import('@playwright/test').Page) => page.getByRole('navigation', { name: 'Hauptmenü' });

test('worker lands on clocking with the worker menu', async ({ page }) => {
  await startAt(page, '06:58');
  await signInOnPhone(page, USERS.skilledWorker);
  await expect(page).toHaveURL(/\/worker\/today$/);
  await expect(page.getByRole('heading', { name: 'Stempeln' })).toBeVisible();
  await expect(menu(page).getByRole('link')).toHaveText(['Stempeln', 'Einteilung', 'Konto', 'Anträge', 'Mehr']);
  await expect(menu(page).getByRole('link', { name: 'Stempeln' })).toHaveAttribute('aria-current', 'page');

  await menu(page).getByRole('link', { name: 'Mehr' }).click();
  await expect(page).toHaveURL(/\/worker\/more$/);
  await expect(page.getByRole('heading', { name: 'Hallo Stefan!' })).toBeVisible();
  await signOutOnPhone(page);
});

test('site foreman gets his own menu, always in German', async ({ page }) => {
  await signInOnPhone(page, USERS.siteForeman);
  await expect(page).toHaveURL(/\/site-foreman\/today$/);
  await expect(menu(page).getByRole('link')).toHaveText(['Heute', 'Freigabe', 'Kolonne', 'Baustelle', 'Mehr']);

  // Polish on this device: site foreman pages stay German, the worker pages (clocking) follow the language
  await page.evaluate(() => localStorage.setItem('tempo-language', 'pl'));
  await page.reload();
  await expect(menu(page).getByRole('link', { name: 'Freigabe' })).toBeVisible();
  await expect(page.getByRole('button', { name: /Sprache wählen/ })).toHaveCount(0);
  await page.goto('/worker/today');
  await expect(page.locator('html')).toHaveAttribute('lang', 'pl');

  await page.evaluate(() => localStorage.setItem('tempo-language', 'de'));
  await page.goto('/site-foreman/more');
  await signOutOnPhone(page);
});

test('wrong password shows the remaining attempts, then sign-in works', async ({ page }) => {
  await signInOnPhone(page, USERS.siteManager, 'falsch-falsch');
  await expect(page.getByText(/Benutzername oder Passwort stimmt nicht\. Noch \d Versuche\./)).toBeVisible();
  await signInOnPhone(page, USERS.siteManager);
  await expect(page).toHaveURL(/\/site-manager\/today$/);
  await expect(menu(page).getByRole('link')).toHaveText(['Heute', 'Freigabe', 'Meine Zeit', 'Baustellen', 'Mehr']);
  await signOutOnPhone(page);
});

test('management has no phone pages and is sent to the office', async ({ page }) => {
  await signInOnPhone(page, USERS.management);
  await expect(page).toHaveURL(/\/no-pages$/);
  await expect(page.getByText('Für deine Rolle gibt es keine Seiten auf dem Handy.', { exact: false })).toBeVisible();
  await expect(menu(page)).toHaveCount(0);
  await page.getByRole('button', { name: 'Dieses Handy abmelden' }).click();
  await expect(page.getByLabel('Benutzername')).toBeVisible();
});

test('pages of a role need a sign-in', async ({ page }) => {
  await page.goto('/worker/today');
  await expect(page).toHaveURL(/\/$/);
  await expect(page.getByLabel('Benutzername')).toBeVisible();
});
