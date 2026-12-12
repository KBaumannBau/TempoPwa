# Tests

Drei Ebenen, wie in TempoVibe (`src/domain/tests` mit Vitest, `tests/klick.spec.ts` mit Playwright):

| Ebene | Wo | Läuft | Inhalt |
|---|---|---|---|
| Fachlogik und API | `api/tests` (PHPUnit 13) | `docker compose exec php vendor/bin/phpunit`, auch in CI vor jedem Deploy | Domäne (z. B. Arbeitszeit, Feiertage, Rechte), API-Operationen über den API-Platform-Test-Client, Datenbank (RLS, Protokoll) |
| Klick-Tests | `e2e/tests` (Playwright 1.66) | `docker compose --profile test run --rm e2e`, nur lokal | die Ketten einmal durch die Oberfläche: Handy (`mobile.*.spec.ts`) und Office (`office.*.spec.ts`) |
| Texte | `e2e/tests/texts.spec.ts` | mit den Klick-Tests (`--project=texts` allein) | jeder feste `tx()`-Text der Handy-App steht in allen sechs Sprachdateien |

## Klick-Tests starten

Voraussetzung: der lokale Stack läuft (`docker compose up -d`) und hat die Testdaten:

```bash
docker compose exec php bin/console tempo:dev:seed-test-users
```

```bash
docker compose exec php bin/console tempo:dev:seed-master-data
```

Dann alle Klick-Tests:

```bash
docker compose --profile test run --rm e2e
```

Nur einen Teil, z. B. die Übersetzungen oder das Office:

```bash
docker compose --profile test run --rm e2e npx playwright test --project=texts
```

```bash
docker compose --profile test run --rm e2e npx playwright test --project=office
```

**Wie es läuft:**

- Der Dienst `e2e` (Profil `test`, Image `mcr.microsoft.com/playwright:v1.66.0-noble`) startet nur auf Abruf. Er teilt das
  Netzwerk von nginx und ruft die App unter `http://localhost:8001` auf. Die Sitzungs-Cookies sind `Secure`, und
  Browser nehmen sie über http nur von `localhost` an.
- Die Tests laufen gegen die echte API und die Entwicklungs-Datenbank mit den erfundenen Testpersonen (README,
  „Lokale Testuser“). Sie ändern dort möglichst nichts. Das Handy wird am Ende jedes Tests abgemeldet.
- Ein Worker nach dem anderen (`workers: 1`): die Tests teilen sich die Testuser. Ein Code des 2. Faktors gilt nur
  einmal; das Office wird darum mit dem Code des nächsten 30-Sekunden-Schritts angemeldet. Zwei Office-Läufe direkt
  hintereinander (unter 30 Sekunden) scheitern am bereits benutzten Code.
- **Feste Uhr:** `startAt(page, '06:58')` in `e2e/tests/support.ts` stellt die Uhr des Browsers wie in TempoVibe auf
  Mittwoch, 25.11.2026. Der Server behält seine Uhr. Für Abläufe, die von der Serverzeit abhängen (Stempeln,
  Freigabe), bekommt die API mit der Stunden-Kette eine Testuhr (`tempo-pl6.10`).
- Fehlerbilder liegen nach einem roten Lauf in `e2e/test-results/` (ignoriert).
- Die Klick-Tests laufen nicht in der Deploy-Pipeline, wie in TempoVibe: sie brauchen den ganzen Stack mit Testdaten.

## Was aus TempoVibe übernommen wird

Die Fälle aus TempoVibe kommen **mit ihrer Kette** in die PHPUnit-Tests der Domäne und in die Klick-Tests:

| TempoVibe | Tempo | Stand |
|---|---|---|
| `rechte.test.ts` | `api/tests/Authorization` (`DefaultRightsTest`, `AccessDeciderTest`, `RightsDocumentationTest`) | übernommen |
| `schutz.test.ts` | `ActionPermissionsTest` (jede Aktion: eine Rolle darf, eine nicht; Fälle für Stammdaten und Stempeln) | Phase 1 übernommen, weitere Aktionen mit ihrer Kette |
| `texte.test.ts` | `e2e/tests/texts.spec.ts` | übernommen |
| `zeit.test.ts`, `raucher.test.ts`, `tagstatus.test.ts`, `freigabe.test.ts`, `zuschlaege.test.ts` | Domäne der Stunden-Kette | Phase 2 |
| `export.test.ts` (Vergleichsdatei ZEITERF.DAT) | Export auf dem Server | Phase 2 |
| `krank.test.ts`, `aufgaben.test.ts` | Anträge, Arbeitskorb | Phase 3 |
| `datensaetze.test.ts` | Demo-Datensätze, in Tempo `tempo:dev:seed-*` | entfällt (keine Demo-Daten im Betrieb) |
| `tests/klick.spec.ts` | `e2e/tests/*.spec.ts`, je Kette eine Datei | Rahmen und Anmeldung übernommen, Abläufe mit ihrer Kette |
| `tests/rechte.spec.ts` (Menü je Rolle) | `mobile.frame.spec.ts`, `office.frame.spec.ts` | Handy und Office-Anmeldung übernommen |

Neue Klick-Tests: eine Datei je Kette (`mobile.hours.spec.ts`, `office.payroll.spec.ts` …), Hilfen in `support.ts`,
Texte und Rollen der Oberfläche statt CSS-Klassen (`getByRole`, `getByLabel`).
