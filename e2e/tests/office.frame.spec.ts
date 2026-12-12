// Office: sign-in with the second factor, menu per right, master data pages of phase 1 (staff, sites).
// TempoVibe: tests/klick.spec.ts, src/components/Pc.tsx, src/screens/pc.
import { expect, test } from '@playwright/test';
import { signInToOffice, USERS } from './support';

test('payroll signs in with the second factor and finds staff and sites', async ({ page }) => {
  await signInToOffice(page, USERS.payroll);
  await expect(page).toHaveURL(/\/office\/payroll\/hours$/);

  const nav = page.getByRole('navigation').first();
  await nav.getByRole('link', { name: 'Mitarbeiter', exact: true }).click();
  await expect(page).toHaveURL(/\/office\/staff$/);
  await expect(page.getByRole('button', { name: /Brandl, Stefan/ })).toBeVisible();

  await nav.getByRole('link', { name: 'Baustellen', exact: true }).click();
  await expect(page).toHaveURL(/\/office\/sites$/);
  await expect(page.getByRole('cell', { name: '25050' })).toBeVisible();
  await page.getByRole('link', { name: 'Archiv' }).click();
  await expect(page).toHaveURL(/\/office\/sites\/archive$/);
});

test('office pages need a sign-in', async ({ page }) => {
  await page.goto('/office/staff');
  await expect(page.getByRole('heading', { name: 'Anmelden' })).toBeVisible();
});
