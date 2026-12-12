# CLAUDE.md – Tempo (Stundenerfassung K. Baumann Bau)

Hinweise für Claude und andere Entwickler, die in diesem Repo arbeiten.

## Worum es geht

Tempo ist die echte Stundenerfassung für eine Baufirma, bestehend aus einer PWA und einer REST-API.
Grundlage ist die klickbare Demo **TempoVibe**. Unser Auftrag hier: **alle Demos aus TempoVibe
strukturiert als echte PWA nachbauen**, mit Server, Datenbank und echter Anmeldung.

Die App hat drei Bereiche und eine Zusatz-App:

- **Mitarbeiter-App (Handy):** stempeln, Tag abschließen, Anträge
- **Polier / Bauleitung (Handy):** Kolonne, Freigaben, Korrekturen
- **PC / Büro:** Personal, Disposition, Lohnbuchhaltung, Export (ZEITERF.DAT), Einkauf, Leitung, Admin
- **NU-App:** für Personen von Nachunternehmern

## Die Referenz: TempoVibe

Pfad: `~/Developer/privat/baumann/TempoVibe` (eigenes Repo, eigenes Claude-Projekt)

- **Zugriff:** Claude hat in diesem Projekt **immer vollen Zugriff** auf das Nebenprojekt TempoVibe
  (lesen und schreiben). Dafür muss nicht extra nachgefragt werden; fehlt der Ordner in der Sitzung,
  wird er direkt mit angefordert.
- TempoVibe ist die **fachliche Wahrheit** für Abläufe, Bildschirme, Texte und Regeln. Bei Unklarheit
  zuerst dort nachsehen, dann fragen.
- Standard ist: aus TempoVibe wird gelesen und übernommen. Geändert wird dort nur, wenn es ausdrücklich verlangt ist.
- Wichtige Dateien dort:
  - `CLAUDE.md`: fachliche Regeln (unten übernommen)
  - `docs/demo-app.md`: alle Rollen, Bildschirme und die Ketten zum Ausprobieren
  - `docs/datenbankschema.sql`: PostgreSQL-Schema, Entwurf 1 (63 Tabellen, Schemas `se` und `protokoll`, RLS)
  - `src/domain/types.ts`: Datenmodell der Demo
  - `src/domain/store.tsx`: alle Aktionen, also die spätere API-Oberfläche
  - `src/domain/zeit.ts`, `lohn.ts`, `zuschlaege.ts`, `zugang.ts`: Fachlogik
  - `src/domain/seed.ts`: Demo-Daten (Vorlage für Fixtures)
  - `src/screens/{worker,site-foreman,site-manager,office,subcontractor}`, `src/components/`: UI
  - `src/i18n/*.json`, `src/domain/texte/*.json`: Übersetzungen und Rechtstexte

## Sprache des Codes: Englisch (verbindlich)

- **Alles im Code ist englisch:** Klassen, Dateien, Ordner, Variablen, Funktionen, Tabellen, Spalten, Aufzählungswerte,
  API-Pfade, JSON-Felder, Kommentare im Code, Testnamen. Englisch ist die Sprache der Programmierer.
- **Auch alle Adressen sind englisch:** API-Pfade und die Routen in Mobile und Office (TempoVibe `/ma/…`, `/p/…`, `/pc/…`
  werden beim Übernehmen der Bildschirme umbenannt, z. B. `/worker/today`; Entscheidung 11.12.2026).
- **Deutsch bleiben** nur die sichtbaren Texte der App (über `tx('Deutscher Text')`, der deutsche Text ist der Schlüssel)
  und die Prosa der Dokumentation in `docs/`. Dateinamen in `docs/` sind englisch.
- Übersetzung der Fachbegriffe und der Tabellen aus dem TempoVibe-Schema: `docs/database/naming.md`.
- Stand: Der gesamte Code ist englisch, auch Grundgerüst, `System`, `i18n`, `offline`, Komponenten, CSS-Klassen und
  -Variablen, Skripte und Konfiguration. Ausgaben der Entwicklerskripte (`deployment.sh`, `post-deploy.sh`, `help` im
  php-Container) bleiben deutsch, sie richten sich an Menschen. Die Zuordnung der TempoVibe-Namen (Ordner, Komponenten,
  CSS-Klassen) steht in `docs/database/naming.md`.

## Aufbau des Repos

```
Tempo/
├── compose.yaml            # Dienste: nginx, php (PHP-FPM), database (PostgreSQL 17), pwa und office (Node/Vite)
├── .env.example            # Vorlage für Ports und Geheimnisse (.env selbst ist ignoriert)
├── docker/
│   ├── php/Dockerfile
│   ├── php/myPhp.ini       # gemountet als conf.d/zzz_myPhp.ini
│   ├── php/home/           # Home des Users www (Composer-Cache), ignoriert
│   ├── nginx/conf/         # nginx.conf, default.conf, pwa-dev.conf, pwa-prod.conf, office-dev.conf, office-prod.conf
│   ├── nginx/start.sh      # wählt PWA_MODE (dev/prod), erzeugt optional Basic Auth
│   └── postgres/           # Init-Skripte (nur beim ersten Start, z. B. Erweiterungen)
├── log/                    # nginx- und PHP-Logs, ignoriert
├── api/                    # Symfony + API Platform
├── pwa/                    # Handy-App: Vite + React + TypeScript + vite-plugin-pwa
├── e2e/                    # Klick-Tests (Playwright) und Prüfung der Übersetzungen, Dienst e2e (Profil test)
├── office/                 # Office-App (PC/Büro): Vite + React + TypeScript, unter /office/, ohne Service Worker
├── deploy/mittwald/        # Apache-Dateien und Server-Skript für die Testinstanz
├── deployment.sh           # Deploy (Push auf main) und Release (Version, Tag) über Git
├── VERSION                 # aktuelle Version, gelesen von API (Swagger, Health), PWA (Fußzeile), README (Badge)
├── README.md               # Einstieg: Umgebungen, Start, Befehle, Deployment
├── .github/workflows/      # Build, Test und Deploy nach Mittwald
├── .beads/                 # Aufgaben (Beads, `bd`), Stand in issues.jsonl, siehe docs/beads.md
├── docs/                   # Gesamtplan (roadmap.md), Architekturentscheidungen (adr/), Offline-Konzept (pwa/), Übernahme-Stand (porting-status.md)
└── CLAUDE.md
```

Ein Repo, kein Git-Submodule. API und PWA ändern sich gemeinsam in einem Commit.

## Technik

**Gemeinsam**
- Alles läuft über `docker compose`. Lokale PHP- oder Node-Installationen sind keine Voraussetzung.
- **Webserver ist nginx mit PHP-FPM**, wie in den anderen Projekten. Kein FrankenPHP, kein Caddy. Die
  `compose.yaml` der API-Platform-Distribution wird dafür nicht übernommen, sondern nach dem Muster der
  übrigen Projekte aufgebaut.
- Ein Origin: nginx liefert `/` als PWA aus (dev: Proxy auf den Vite-Devserver mit HMR-Websocket, prod:
  statischer Build) und `/api` per FastCGI an PHP-FPM. Kein CORS, Cookies und Service-Worker-Scope
  bleiben einfach.
- Konkrete Versionen (festgelegt beim Aufsetzen am 20.11.2026, Lockfiles sind maßgeblich):

  | Teil | Version |
  |---|---|
  | PHP | 8.4 (`php:8.4-fpm`) |
  | Symfony | 8.1 (`8.1.*`) |
  | API Platform | 5.0 (`api-platform/symfony`, `api-platform/doctrine-orm`, Tests: `api-platform/test`) |
  | Doctrine | ORM 3.8, DoctrineBundle 3.4, Migrations-Bundle 4.0 |
  | PHPUnit | 13 |
  | PostgreSQL | 17 (`postgres:17`, wie die Testinstanz bei Supabase) |
  | Node | 22 (`node:22`) |
  | Vite | 8.3 |
  | React / React DOM | 19.3 |
  | React Router | 8.5 (Paket `react-router`, BrowserRouter) |
  | TypeScript | 5.9 (nicht 7: `openapi-typescript` verlangt TypeScript 5) |
  | vite-plugin-pwa | 2.0 |
  | openapi-typescript / openapi-fetch | 7.13 / 0.17 |
  | nginx | `nginx:latest` |

- Symfony 8.x statt 7.4 LTS: Minor-Updates alle sechs Monate sind ohne Brüche, so entfällt später ein großer
  Sprung von 7.4 auf 8.4 LTS (November 2027).

**Befehle**
- Start: `cp .env.example .env` (Werte setzen), dann `docker compose up -d`; PWA unter `http://localhost:${HTTP_PORT}`.
- PHP: `docker compose exec php bin/console …`, `docker compose exec php composer …`, Tests `docker compose exec php vendor/bin/phpunit`
  (vorher einmal `bin/console doctrine:database:create --env=test` und nach jeder neuen Migration
  `bin/console doctrine:migrations:migrate -n --env=test`).
- Klick-Tests und Übersetzungen: `docker compose --profile test run --rm e2e` (Playwright in `e2e/`, gegen den lokalen Stack mit
  Testusern, nur lokal). Jede Kette bekommt ihre Klick-Tests und übernimmt die Fälle aus TempoVibe; Doku `docs/testing.md`.
- Statische Analyse: `docker compose exec php vendor/bin/phpstan` (Level 9, ohne Baseline, `api/phpstan.dist.neon`;
  braucht den dev-Container-Cache, notfalls vorher `bin/console cache:warmup`). Muss fehlerfrei sein, läuft auch in CI.
- Logging: jede Anfrage hat eine Request-ID (`X-Request-Id`, in Antwort, Fehlern, Logs und `audit.entry`). Keine
  Namen, Passwörter, Cookies, Tokens oder Bodies ins Log, Person nur als `person_id`. Konzept: `docs/api/logging.md`.
- PWA: `docker compose exec pwa npm run build`, Typen neu erzeugen `docker compose exec pwa npm run api:types`.
- Prod-Modus lokal prüfen: `npm run build`, dann `PWA_MODE=prod docker compose up -d nginx`.
- Aufbau der API: je Kontext `src/<Context>/{Domain,Application,Infrastructure,Api}`; API-Resources (DTOs) und
  State Provider/Processor unter `Api/`. Die Domänenklassen werden per **XML-Mapping** aus
  `Infrastructure/Doctrine/Mapping` gespeichert (keine Doctrine-Attribute in der Domäne), Repositories als
  Interfaces in `Domain/`, Umsetzung in `Infrastructure/Doctrine/`. Beispiel: `src/Access`.
- API-Pfade nach Kanal (ADR 0005): Handy unter `/api/mobile/…` (Cookie `tempo_device`), Office unter `/api/office/…`
  (Cookie `tempo_office`), jeweils mit `…/auth/{login,password,me,logout}`. Ohne Kanal nur `/api/health` und `/api/docs`.
  Braucht eine Operation beide Kanäle, gibt es sie in beiden Pfaden mit denselben DTOs, Providern/Processoren und
  derselben Fachlogik; eigener Processor nur, wo der Kanal sich anders verhält (Anmeldung).
- Rechte: geltend je Rolle in `tempo.role_permission` (vom Admin änderbar, protokolliert), Startwerte in
  `api/src/Authorization/Domain/DefaultRights.php`, Doku `docs/rights.md` (per Test geprüft, neu schreiben mit
  `bin/console tempo:rights:table`). Keine Rechte je Person. Jede fachliche Operation steht in `ActionPermissions` und prüft
  `is_granted('action:<name>')` (mit Baustellen als Subjekt bei „nur eigene Baustellen“). Die Apps bekommen die Rechte
  der Person in `…/auth/me` → `permissions`.
- Datenbank: Tabellen im Schema `tempo`, Migrationen von Hand geschrieben (kein `doctrine:schema:update`/Diff).
  `text` mit `CHECK` statt PostgreSQL-Enums.

**Docker-Setup (Muster wie in den anderen Projekten, Vorlage: `als-crm-api`)**
- Kein FrankenPHP, kein Caddy, keine Docker-Dateien aus der API-Platform-Distribution.
- Dienste mit festen Namen `nginx`, `php`, `database`, `pwa`; `container_name` mit Präfix `tempo-`
  (z. B. `tempo-nginx`); ein Netzwerk `app_network` (bridge).
- Ports immer über Variablen mit Default: `${HOST_IP:-0.0.0.0}:${HTTP_PORT:-8011}:8001`, ebenso für die Datenbank.
- Das ganze Repo wird nach `/var/www/html` gemountet (`:cached`), in `nginx` und `php`.
- **php:** eigenes Image `docker/php/Dockerfile` auf Basis `php:8.4-fpm`.
  - Erweiterungen nur nach Bedarf: `pdo_pgsql`, `intl`, `opcache`, `bcmath`, `zip`; dazu Xdebug, Composer, Symfony CLI.
  - Läuft als User `www` (UID/GID 1000), Port 9000, `CMD ["php-fpm"]`.
  - `docker/php/myPhp.ini` wird nach `/usr/local/etc/php/conf.d/zzz_myPhp.ini` gemountet: `date.timezone = Europe/Berlin`,
    Xdebug mit `client_host = host.docker.internal`, Port 9003, `idekey = phpstorm`.
  - `PHP_IDE_CONFIG: 'serverName=docker'` für PhpStorm.
  - `docker/php/home/` nach `/home/www` gemountet.
- **nginx:** `image: nginx:latest`, Konfiguration aus `docker/nginx/conf/{nginx.conf,default.conf}` gemountet, Logs nach `./log`.
  - `/api`, `/bundles`, `/_profiler` und `/_wdt` gehen per FastCGI an `php:9000`, Document Root ist `/var/www/html/api/public`.
  - `/` geht in dev per `proxy_pass` an `pwa:5173` (mit `Upgrade`/`Connection` für den HMR-Websocket) und
    in prod an den statischen Build `pwa/dist` (`try_files $uri /index.html`; `sw.js` und `index.html` ohne Cache).
  - Security-Header und `deny` für versteckte Dateien und Symfony-Verzeichnisse wie in der Vorlage.
  - Optional Basic Auth für Testinstanzen: `.htpasswd` wird beim Start aus `BASIC_AUTH_USERS` (`user:pass,user:pass`)
    erzeugt, wie in der Vorlage. Die App-Anmeldung läuft über ein Cookie und kommt der Basic Auth nicht in die Quere.
- **database:** `postgres:17`, Daten in einem benannten Volume, Init-Skripte aus `docker/postgres/`.
- **pwa:** `node:22`, startet `npm run dev -- --host 0.0.0.0` in `pwa/`. In prod nur Build, kein laufender Node-Dienst.
- **Geheimnisse:** Anders als in `als-crm-api` ist die `compose.yaml` hier versioniert. Darum stehen in ihr **keine**
  Passwörter, Schlüssel oder Tokens. Alles kommt aus `.env` (ignoriert) über `${VAR}` oder `env_file`,
  dazu eine `.env.example` mit Platzhaltern.

**API (`api/`)**
- Symfony + API Platform, PHP strict types, PostgreSQL 17
- DDD und Clean Architecture: Fachlogik liegt in der Domäne, nicht in Controllern oder Entities.
  - Doctrine-Entities sind **keine** API-Resources. Die API arbeitet mit eigenen DTO-Resources und
    State Providers / Processors.
  - Fachliche Aktionen (z. B. „Tag senden“, „Tag freigeben“, „Antrag genehmigen“) sind eigene Operationen
    mit eigenem Processor, kein generisches PATCH auf Status-Felder.
- Datenbank nach `docs/datenbankschema.sql` aus TempoVibe. Das Schema wird in Doctrine-Migrationen
  überführt; Abweichungen werden in `docs/` begründet.
- **Row Level Security:** Die App wechselt **je Anfrage** in die Rolle `tempo_app` (`SET ROLE`, kein `DELETE`) und
  setzt `app.person_id`, `app.role`, `app.channel` und bei Bedarf `app.reason` (TempoVibe: `se_app`, `app.rolle`,
  `app.warum`). Das passiert zentral (`System/Infrastructure`: `DatabaseSessionListener`, Doctrine-Middleware),
  nie verstreut im Code. Jede neue Fachtabelle bekommt in ihrer Migration den Protokoll-Trigger `audit.record(…)`
  und ihre Policies. Konzept: `docs/database/foundation.md`. Die Rechte prüft die Datenbank, die App prüft
  zusätzlich über Voter.
- Tests: PHPUnit; API-Tests über den API-Platform-Test-Client.

**PWA (`pwa/`)**
- Vite, React 19, React Router, TypeScript strict, `vite-plugin-pwa`
- API-Typen werden aus dem OpenAPI-Schema der API **generiert** (`src/api/generated/`, nicht von Hand ändern).
- Offline: Stempeln muss ohne Netz funktionieren. Stempelungen landen in einer lokalen Warteschlange
  (IndexedDB) und werden nachgesendet (Herkunft `nachgesendet`). Der Server ist führend.
  Verbindliches Konzept: `docs/pwa/offline.md` (Ereignisse mit Client-UUID statt Zustandsabgleich,
  idempotente Operationen, ein Besitzer je Tag, fachliche Klärfälle statt technischer Konflikte).
- App-Icons: `pwa/scripts/icons.mjs` (weißes „K.“ auf `#0077c8`), Installation auf dem Handy im README.
- Die Struktur der Bildschirme aus TempoVibe bleibt erhalten, mit englischen Ordnern: `ma` → `worker`, `polier` →
  `site-foreman`, `bau` → `site-manager`, `nu` → `subcontractor` (`src/screens/…`).
- Rahmen jeder Handy-Seite: `Page` (`pwa/src/components/Controls.tsx`, TempoVibe `Seite`) mit `menu` für das Menü unten.
  Menü, Adressen (englisch) und Startseite je Bereich in `pwa/src/navigation.tsx`, Bereich nach den Rechten `app.*`. Eine fertige
  Seite ersetzt in `App.tsx` (`BUILT`) den Platzhalter `Planned`.

**Office-App (`office/`)**
- Die PC-Seiten aus TempoVibe (`#/pc/…`, dort „Desktop-Version“ in derselben App) sind eine **eigene App**:
  `office/`, ausgeliefert unter `/office/` (gleicher Origin, Vite `base: '/office/'`, Router-`basename`).
- Kein Service Worker, kein Offline, nur deutsch. Die PWA schließt `/office/` aus ihrem `navigateFallback` aus.
- Anmeldung über die Office-Operationen der API (`/api/office/auth/*`, ADR 0005), `office/src/screens/Login.tsx`.
- Rahmen jeder Seite: `OfficePage` (`office/src/components/OfficePage.tsx`, TempoVibe `PcSeite`): Menü je Recht aus
  `…/auth/me` → `permissions`, Kopf mit EINEM Hauptknopf, EINE Leiste, Reiter. Menü, Adressen (englisch) und Startseite
  je Rolle stehen in `office/src/navigation.ts`; Bausteine in `components/Controls.tsx`. Eine fertige Seite ersetzt
  in `App.tsx` (`PAGES`) den Platzhalter `Planned`.
- `docker compose exec office npm run build` muss fehlerfrei durchlaufen.
- Der Zustand aus `store.tsx` (localStorage) wird durch API-Aufrufe ersetzt. Kein localStorage für Fachdaten.
- `npm run build` (Typecheck und Build) muss fehlerfrei durchlaufen.

## Vorgehen beim Übernehmen der Demos

Bildschirm für Bildschirm, entlang der Ketten aus `docs/demo-app.md`:

1. Kette wählen (z. B. Stunden: stempeln → Polier → Bauleitung → Lohnbuchhaltung → ZEITERF.DAT).
2. Benötigte Tabellen aus dem Schema als Migration und Entities anlegen.
3. Fachlogik aus `src/domain/*.ts` **auf den Server** holen (Domäne in `api/`). Berechnungen für Lohn,
   Zuschläge, Pausen, Feiertage, Konto und Export laufen auf dem Server. Die PWA zeigt nur an
   und rechnet höchstens zur Vorschau.
4. API-Operationen anlegen, OpenAPI-Typen neu generieren.
5. Bildschirm aus TempoVibe übernehmen und an die API anschließen.
6. Kette im Browser durchklicken und mit der Demo vergleichen.
7. Stand in `docs/porting-status.md` abhaken (welcher Bildschirm, welche Kette, was fehlt).

Reihenfolge-Vorschlag: Anmeldung/Zugang → Stunden-Kette → Anträge → Disposition → NU → Kosten/Leitung.

## Aufgaben: Beads (`bd`)

Offene Arbeit für Mobile, Office, API und Deployment steht in Beads (`.beads/`, Präfix `tempo-`). Ausführlich:
`docs/beads.md`.

- Zu Beginn `bd ready` (oder `bd show <id>` für die genannte Aufgabe); vor dem Arbeiten `bd update <id> --claim`,
  danach `bd close <id> --reason "…"`. Neue Arbeit, die beim Arbeiten auffällt, als Issue anlegen statt sie still
  mitzuerledigen (`--deps discovered-from:<id>`).
- **`roadmap.md` ist der Gesamtplan (Phasen 1–8, MVP = Phase 1–3), `porting-status.md` das Inventar der Bildschirme,
  Beads der Arbeitsstand** (je Phase ein Epic). Nicht jeden Bildschirm als Issue
  anlegen. Wer ein Issue schließt, hakt die fertigen Bildschirme im selben Change in `porting-status.md` ab.
- Labels: `mobile`, `office`, `api`, `infra`. Schritte eines ADR als Kinder eines Epics.
- `bd` pusht nicht (`no-push`, kein Dolt-Remote). **`bd init` und `bd config unset sync.remote` legen selbst
  Git-Commits an:** nicht ausführen, oder den Commit sofort mit `git reset --mixed HEAD~1` zurücknehmen.
- `.beads/issues.jsonl` ist der exportierte Stand und wird vom Menschen mit dem Code committet.

## Sprachen

- Texte laufen über `tx('Deutscher Text')`. Der deutsche Text ist der Schlüssel.
- Übersetzungen in `pwa/src/i18n/{en,fr,hr,it,pl,ro}.json` (aus TempoVibe übernehmen). Jeder neue `tx`-Text in
  Mitarbeiter- und NU-Bildschirmen braucht einen Eintrag in allen sechs Dateien.
- Polier, Bauleitung und PC bleiben deutsch.
- Längere Hilfe- und Rechtstexte stehen in `texte/*.json`. In der echten App kommen Rechtstexte versioniert
  aus der Datenbank (`se.rechtstext`, Bestätigungen in `se.bestaetigung`).
- Die **Datenschutztexte** sind Rechtstexte. Sie werden nur nach Freigabe durch die Geschäftsleitung oder
  den Datenschutzbeauftragten geändert.

## Grundsätze der Daten (aus dem Datenbankkonzept)

1. **Nichts wird überschrieben.** Korrekturen sind neue Einträge, das Original bleibt und verweist auf
   seinen Ersatz. Kontostände sind nur Buchungen.
2. **Jeder sieht nur, was er braucht.** Die Datenbank prüft die Rechte selbst (RLS), nicht nur die App.
3. **Jede Datenart bekommt beim Entstehen ein Löschdatum.**
- Zeitpunkte als `timestamptz` in UTC, der Arbeitstag zusätzlich als `date` nach deutscher Zeit.
- Keine Standort-Koordinate der Person, nur das Ergebnis des Vergleichs mit der Baustelle.
- PIN, Passwort und Anmelde-Code nur als Hash.
- Dateien in der getrennten Dateiablage, in der Datenbank nur der Steckbrief.
- Das Änderungsprotokoll (`protokoll.eintrag`) ist nur anfügbar.

## Fachliche Regeln (vom Auftraggeber festgelegt)

**Tagesabschluss im Handy.** Nach „Arbeitsende“ kommen zwei Schritte:
1. Zuschläge wählen
2. Tag prüfen, dann an den Prüfer (Polier) senden

Fahrtkosten, Verpflegung und Wegezeit trägt der Mitarbeiter nicht ein. Die Lohnbuchhaltung ermittelt sie
aus den Zeiten und der Baustelle.

**Freigabe nach dem Vier-Augen-Prinzip.**
- Niemand gibt seinen eigenen Tag frei: Den Tag eines Poliers gibt die Bauleitung frei, den Tag eines
  Bauleiters die Oberbauleitung.
- Wer Zeiten nachträgt, gibt sie nicht frei. Der Mitarbeiter muss nachgetragene Zeiten bestätigen.
- Bei einem Baustellenwechsel gibt jeder Polier die Stunden seiner eigenen Baustelle frei.
- Diese Regeln setzt der **Server** durch, nicht nur die Oberfläche.

**Anträge.** Urlaub, Frei vom Konto und Arbeitsbefreiung gehen an die Oberbauleitung. Urlaub geht danach
noch an die Geschäftsführung (2. Stufe).

**Zuschläge.** Nach BRTV Bau (Logik in `zuschlaege.ts`). Jeder Info-Text sagt eindeutig, wann der Zuschlag
bezahlt wird und wann nicht. Nachtzeit 20–05 Uhr, Feiertage Bayern.

**Export.** ZEITERF.DAT: 55 Zeichen je Zeile, CRLF, Windows-1252. Ein zweiter Export im selben Monat ist ein
Nachtrag. Wird auf dem Server erzeugt.

**Onboarding.**
- Der Mitarbeiter bekommt per Post einen Brief mit Einmal-Passwort (Format XXXX-XXXX, 14 Tage gültig).
- Bei der ersten Anmeldung legt er sofort ein eigenes Passwort fest.
- Danach bleibt das Handy angemeldet (in der echten App über ein langlebiges, widerrufbares Geräte-Token,
  `se.geraet`).
- Die PIN gibt es nur noch für Mitarbeiter ohne Handy.
- Passwörter nur als Hash auf dem Server.

## Anmeldung

**Entschieden:** Keine OIDC/Entra-Anmeldung. Die TempoVibe-README beschreibt noch SSO über Entra ID mit
Token-Exchange, das ist **gekippt** und wird nicht gebaut. Vorerst gibt es eine normale Anmeldung mit
Konten in der eigenen Datenbank.

- Konten und Zugänge nach Schema: `se.zugang`, `se.einladung`, `se.anmeldecode`, `se.geraet`,
  `se.zweiter_faktor`. Symfony Security mit eigenem User Provider auf diese Tabellen.
- Passwörter, PIN und Codes nur als Hash (Symfony PasswordHasher, `auto`).
- Handy: Einmal-Passwort aus dem Brief → eigenes Passwort → das Gerät bleibt angemeldet über ein
  langlebiges, widerrufbares Geräte-Token (`se.geraet`). PIN nur für Mitarbeiter ohne Handy.
- PC: E-Mail und Passwort, zweiter Faktor (TOTP/Passkey) laut Schema. Sperre nach 5 Fehlversuchen wie in der Demo.
- Sitzung über ein HttpOnly-, Secure-, SameSite-Cookie (gleicher Origin). Keine Tokens im localStorage.
- Login-Rate-Limit (Symfony RateLimiter) und Protokoll der Anmeldungen.
- Die Anmeldung ist hinter einer Schnittstelle gekapselt, damit später ein SSO-Anbieter ergänzt werden kann,
  ohne die Fachlogik anzufassen.
- **Umgesetzt** (Kontext `api/src/Access`, PWA `pwa/src/auth`): `POST /api/mobile/auth/login`, `POST /api/mobile/auth/password`,
  `GET /api/mobile/auth/me`, `POST /api/mobile/auth/logout`; Geräte-Token im HttpOnly-Cookie `tempo_device` statt JWT (ADR 0004).
  Konzept, Fehlercodes und Offline-Anmeldung: `docs/pwa/authentication.md`.
- **Office** (ADR 0005): ein Konto, dasselbe Passwort, Anmeldung mit E-Mail, dann 2. Faktor (TOTP,
  `POST /api/office/auth/second-factor`, Wiederherstellungscodes), nur mit Recht `office.use`; eigene Office-Sitzung
  `POST /api/office/auth/login`, `GET /api/office/auth/me`, `POST /api/office/auth/logout` (Cookie `tempo_office`, Pfad
  `/api/office`, 30 Min. Leerlauf, höchstens 10 Std.). Jede Anmeldung steht mit Kanal im Protokoll (`audit.sign_in`). Eine Office-Anmeldung meldet das Handy nicht ab. Die erste Anmeldung mit dem Brief geht für
  Office-Rollen auch im Office (`POST /api/office/auth/password`, ADR 0005 Schritt 7a); Gewerbliche nur am Handy. Netzsperre für das Office ist Sache der
  Infrastruktur, nicht der App. Offen: Einladung per E-Mail-Link (`tempo-6tm.8`).
- **Benutzer und Rollen** (Office `/admin`, nur `office.admin`): Benutzer anlegen, Rolle firmenweit ändern, Zugang
  sperren/entsperren, Brief mit Einmal-Passwort, 2. Faktor zurücksetzen, technisches Protokoll (`/api/office/users…`,
  `/api/office/technical-log`); Rechte je Rolle unter `/admin/rights` (`/api/office/rights`, ändert `tempo.role_permission`).
- Erste Anmeldung nur online; danach öffnet die PWA eine gesperrte App auch offline über einen Tresor
  (PBKDF2 + AES-GCM, `pwa/src/auth/vault.ts`). Server zuerst: Ist er erreichbar, entscheidet er.
- **Mitarbeiter** (Office `/staff`, Recht `staff.manage`, `/api/office/staff…`): anlegen (Personalnummer vom System), Stammdaten,
  Gruppe und Arbeitszeit ab dem nächsten Monat, Brief, Zugang sperren. Ohne Office weiterhin `bin/console tempo:access:create-person`
  (mit `--email` für das Office) und `bin/console tempo:access:issue-letter`. Ablauf Schritt für Schritt: `docs/howto/first-login.md`.
- **Baustellen** (Office `/sites` mit Reiter Archiv, Recht `sites.manage`, `/api/office/sites…`): anlegen, Bauleiter/Polier ab heute
  wechseln, archivieren, wiederherstellen.
- Lokale Testuser für alle Rollen: `bin/console tempo:dev:seed-test-users` (Passwort `baumann1`, ohne Passwortwechsel,
  nur dev/test, Tabelle im README; Office mit E-Mail und festem TOTP-Schlüssel, Code mit `bin/console tempo:dev:totp-code`). Der echte Weg für den Go-Live bleibt Brief mit Einmal-Passwort → eigenes Passwort.
- Nachunternehmer-Personen kommen später (eigene Kennung als `username`, Spalte für die NU-Firma).

## Wortwahl und Daten

- Sag „Lohnbuchhaltung“, nicht den Namen des Dienstleisters.
- Sag „IT“ für den IT-Dienstleister.
- Keine Namen echter Personen der Firma in Fixtures, Tests oder Beispielen. Die erfundenen Personen aus
  `seed.ts` dürfen als Fixtures übernommen werden.

## Git und Geheimnisse

- Remote: `https://github.com/KBaumannBau/TempoPwa.git` (das Repo heißt historisch „TempoPwa“, enthält aber
  das ganze Monorepo mit API und PWA). Das leere Repo `TempoRest` wird nicht verwendet.
- **Niemals committen oder pushen.** Änderungen bleiben im Working Tree; committet wird von Hand.
- Keine Zugangsdaten, Schlüssel oder `.env`-Werte ins Repo. Nur `.env.example` mit Platzhaltern.
- Die Demo TempoVibe deployt bei jedem Push auf `main` automatisch auf die Testadresse (Mittwald, GitHub
  Actions).
- **Tempo deployt ebenso bei jedem Push auf `main`** (`.github/workflows/deploy.yml`, ADR 0003): erst API bauen und
  testen sowie PWA bauen, nur wenn beides grün ist per rsync nach Mittwald:
  API → `/home/p-yt27xz/html/tempo-api`, PWA → `/home/p-yt27xz/html/tempo-app`, Office → `/home/p-yt27xz/html/tempo-office`
  (Build unter `office/`, die Wurzel leitet auf `/office/`). Ein Push ist also sofort live.
  - Secrets wie in TempoVibe: `TEMPO_SSH_PRIVATE_KEY`, `TEMPO_SSH_HOST`, `TEMPO_SSH_USER`, `TEMPO_SSH_PORT`;
    dazu die Variable `TEMPO_API_URL`. Die PWA auf Mittwald hat **keine Basic Auth** mehr (sonst laden Handys
    Manifest und Icons nicht, und das Logo fehlt); geschützt ist sie durch die eigene Anmeldung der App.
  - Apache-Dateien und Server-Skript für Mittwald liegen in `deploy/mittwald/`.
  - **Versionen:** Quelle ist `VERSION`. Push auf `main` deployt `X.Y.Z+<commit>`, ein Tag `vX.Y.Z` deployt `X.Y.Z`
    und legt ein GitHub-Release an. `./deployment.sh release [patch|minor|major|X.Y.Z]` erhöht die Version
    (VERSION, README-Badge, `pwa/package.json`), committet, taggt und pusht – das Skript führt der Mensch aus,
    nicht Claude (keine Commits/Pushes durch Claude).
  - Geheimnisse der API nur in `tempo-api/.env.local` auf dem Server. Der Deploy legt sie an bzw. ergänzt nur fehlende
    Werte und Platzhalter: `APP_SECRET` und `TOTP_ENCRYPTION_KEY` (Schlüssel für den 2. Faktor, nie ändern) entstehen
    einmalig auf dem Server, `DATABASE_URL` kommt aus dem Secret
    `TEMPO_API_DATABASE_URL`, CORS (PWA und Office) und `DEFAULT_URI` aus dem Workflow; diese beiden setzt der Deploy jedes Mal
    (`.env.local.managed`). Sonst bleibt von Hand Geändertes erhalten. Testdaten auf Supabase einmalig mit den Seed-Befehlen (README).
    Das Beispiel `deploy/mittwald/api/.env.local.example` wird mit auf den Server synchronisiert.

## Offene Punkte

- [ ] Betrieb: On-Prem-VM (laut README); Pipeline für die Testinstanz bei Mittwald ist eingerichtet (ADR 0003)
- [ ] Mittwald: Domains für tempo-app/tempo-api/tempo-office (ein Origin mit Pfad `/api`?)
- Datenbank der Testinstanz: Supabase-Projekt `tempo-test` (Region eu-central-1, PostgreSQL 17), Verbindung über den
  Session-Pooler `aws-0-eu-central-1.pooler.supabase.com:5432` mit TLS (ADR 0003). Nur Testdaten.
- [ ] Offene Punkte aus dem Schema: Verschlüsselung NU-Stundensätze, RLS für `ausweis_sichtung`,
      wer setzt Löschsperren, restliche RLS-Regeln (Kosten, Disposition), Aufbewahrung 8 oder 10 Jahre
- [ ] Format ZEITERF.DAT, Nachtrag und Stunden über 9,99 mit der Lohnbuchhaltung bestätigen
- [ ] Noch nicht gebaut in der Demo: E-Mail und Push, Abruf der Krankschreibung, PDF (Stundenzettel,
      Nachweis für den Bauherrn)
- [ ] Fristen und Texte mit „Vorschlag“ oder „rechtlich prüfen“ sind noch nicht bestätigt
