import { readFileSync } from 'node:fs';
import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

// Office app (desktop, PC pages of TempoVibe under #/pc). Separate from the phone PWA in pwa/,
// same origin under /office/ behind nginx (docker/nginx/conf/office-*.conf), API under /api.
// No service worker: the office works online at the desk.

function appVersion(): string {
  if (process.env.APP_VERSION) return process.env.APP_VERSION;
  try {
    return `${readFileSync(new URL('../VERSION', import.meta.url), 'utf8').trim()}+local`;
  } catch {
    return 'unknown';
  }
}

// The browser only talks to nginx; the HMR websocket therefore goes through HTTP_PORT.
const httpPort = Number(process.env.HTTP_PORT ?? 8011);

export default defineConfig({
  base: '/office/',
  define: {
    __APP_VERSION__: JSON.stringify(appVersion()),
  },
  plugins: [react()],
  server: {
    host: '0.0.0.0',
    port: 5174,
    strictPort: true,
    hmr: { clientPort: httpPort },
    watch: process.env.VITE_POLLING === '1' ? { usePolling: true, interval: 300 } : undefined,
  },
  build: {
    sourcemap: true,
  },
});
