// Click tests of the chains through the real stack (nginx, PWA, office, API, database), as TempoVibe tests/klick.spec.ts.
// Runs in the Docker service "e2e" (compose profile "test") in the network of nginx, so the app is at localhost:8001:
// the session cookies are Secure, which browsers accept over http only on localhost.
// Needs the dev test users: bin/console tempo:dev:seed-test-users and tempo:dev:seed-master-data. Guide: docs/testing.md.
import { defineConfig, devices } from '@playwright/test';

export default defineConfig({
  testDir: './tests',
  // The tests sign in with the shared test users; one after another keeps the login counters and TOTP steps apart
  workers: 1,
  fullyParallel: false,
  reporter: [['list']],
  outputDir: './test-results',
  use: {
    baseURL: process.env.E2E_BASE_URL ?? 'http://localhost:8001',
    trace: 'off',
    locale: 'de-DE',
    timezoneId: 'Europe/Berlin',
  },
  projects: [
    // Phone app as on an Android phone (TempoVibe: 420 px wide)
    { name: 'mobile', testMatch: /mobile\..*spec\.ts/, use: { ...devices['Pixel 7'] } },
    { name: 'office', testMatch: /office\..*spec\.ts/, use: { viewport: { width: 1440, height: 900 } } },
    { name: 'texts', testMatch: /texts\.spec\.ts/ },
  ],
});
