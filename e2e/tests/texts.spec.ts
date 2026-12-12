// Translations (TempoVibe src/domain/tests/texte.test.ts): every fixed tx() text of the phone app needs an entry in all
// six language files. German only, without translation: the pages of site foreman and site manager (germanOnly in
// pwa/src/i18n/index.ts). The office is its own, German-only app and is not checked. Unused entries are only reported.
import { readdirSync, readFileSync, statSync } from 'node:fs';
import { join, relative, sep } from 'node:path';
import { expect, test } from '@playwright/test';

const ROOT = join(import.meta.dirname, '..', '..', 'pwa');
const SRC = join(ROOT, 'src');
const LANGUAGES = ['en', 'fr', 'hr', 'it', 'pl', 'ro'] as const;
const GERMAN_ONLY = [`screens${sep}site-foreman${sep}`, `screens${sep}site-manager${sep}`];
const germanOnly = (file: string) => GERMAN_ONLY.some((x) => file.includes(x));

function files(dir: string): string[] {
  return readdirSync(dir).flatMap((f) => {
    const p = join(dir, f);
    if (statSync(p).isDirectory()) return f === 'generated' ? [] : files(p);
    return /\.tsx?$/.test(f) ? [p] : [];
  });
}

/** tx("…") or tx('…') with a fixed text as first argument */
function keys(text: string): string[] {
  const found: string[] = [];
  for (const m of text.matchAll(/\btx\(\s*("(?:[^"\\]|\\.)*"|'(?:[^'\\]|\\.)*')/g)) {
    const raw = m[1]!;
    found.push(raw[0] === '"' ? JSON.parse(raw) : JSON.parse(`"${raw.slice(1, -1).replace(/\\'/g, "'").replace(/"/g, '\\"')}"`));
  }
  return found;
}

/** Menu texts of worker and subcontractor (navigation.tsx, translated with tx(item.text)) */
function menuKeys(text: string): string[] {
  const blocks = [/worker: \[([\s\S]*?)\],/, /subcontractor: \[([\s\S]*?)\],/].map((re) => text.match(re)?.[1] ?? '');
  return blocks.flatMap((block) => [...block.matchAll(/text: '([^']+)'/g)].map((m) => m[1]!));
}

const used = new Map<string, Set<string>>();
const use = (key: string, file: string) => {
  if (!used.has(key)) used.set(key, new Set());
  used.get(key)!.add(relative(ROOT, file));
};
for (const f of files(SRC)) for (const k of keys(readFileSync(f, 'utf8'))) use(k, f);
const navigation = join(SRC, 'navigation.tsx');
for (const k of menuKeys(readFileSync(navigation, 'utf8'))) use(k, navigation);

const words = Object.fromEntries(LANGUAGES.map((l) => [l, JSON.parse(readFileSync(join(SRC, 'i18n', `${l}.json`), 'utf8')) as Record<string, string>]));

for (const language of LANGUAGES) {
  test(`${language}.json has every text that needs a translation`, () => {
    const missing: string[] = [];
    for (const [key, where] of used) {
      const required = [...where].filter((f) => !germanOnly(f));
      if (required.length && !words[language]![key]) missing.push(`${required[0]}: „${key}“`);
    }
    expect(missing, `pwa/src/i18n/${language}.json lacks ${missing.length} entries`).toEqual([]);
  });
}

test('finds the texts at all', () => {
  expect(used.size).toBeGreaterThan(40);
  expect(menuKeys(readFileSync(navigation, 'utf8'))).toContain('Stempeln');
});
