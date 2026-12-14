# Tempo – Stundenerfassung K. Baumann Bau

![Version](https://img.shields.io/badge/version-0.1.0-1f3a5f)
[![Deploy to Mittwald](https://github.com/KBaumannBau/TempoPwa/actions/workflows/deploy.yml/badge.svg)](https://github.com/KBaumannBau/TempoPwa/actions/workflows/deploy.yml)
![PHP 8.4](https://img.shields.io/badge/PHP-8.4-777bb4)
![Symfony 8.1](https://img.shields.io/badge/Symfony-8.1-000000)
![React 19](https://img.shields.io/badge/React-19-61dafb)
![PostgreSQL 17](https://img.shields.io/badge/PostgreSQL-17-336791)

Tempo ist die echte Stundenerfassung für K. Baumann Bau: eine **PWA** für das Handy, eine **Office-App** für
den PC im Büro und eine **REST-API** mit Datenbank und echter Anmeldung. Fachliche Vorlage ist die klickbare Demo **TempoVibe**. Ihre Bildschirme
und Abläufe werden hier Kette für Kette nachgebaut.

| Bereich | Wer | Was |
|---|---|---|
| Mitarbeiter-App (Handy) | Facharbeiter, Helfer, Azubis | stempeln, Tag abschließen, Anträge |
| Polier / Bauleitung (Handy) | Polier, Bauleitung | Kolonne, Freigaben, Korrekturen |
| Office-App (PC, eigene App unter `/office/`) | Lohnbuchhaltung, Disposition, Einkauf, Leitung, Admin | Personal, Disposition, Export ZEITERF.DAT |
| NU-App | Personen von Nachunternehmern | Stunden, Nachweise, Mindestlohnerklärung |

## Umgebungen

| App | Lokal | Testinstanz (Mittwald) |
|---|---|---|
| **Tempo Mobile** (Handy-PWA) | [localhost:8011](http://localhost:8011) | [tempo-app.p-yt27xz.project.space](https://tempo-app.p-yt27xz.project.space/) |
| **Tempo Office** (PC/Büro) | [localhost:8011/office/](http://localhost:8011/office/) | [tempo-office.p-yt27xz.project.space/office/](https://tempo-office.p-yt27xz.project.space/office/) |
| **Baumann API** | [/api/docs](http://localhost:8011/api/docs) · [/api/health](http://localhost:8011/api/health) | [/api/docs](https://tempo-api.p-yt27xz.project.space/api/docs) · [/api/health](https://tempo-api.p-yt27xz.project.space/api/health) |

Lokal läuft alles über einen Origin (Port über `HTTP_PORT` in `.env`), dazu der Symfony-Profiler unter `/_profiler`.
Fachliche Referenz ist der klickbare Prototyp **TempoVibe** (eigenes Repo): https://tempo-vibe.p-yt27xz.project.space/

Die laufende Version steht in der **Fußzeile der App**, als **Badge im Kopf von `/api/docs`** und im Feld
`version` von `/api/health`. Testdeploys aus `main` tragen die Commit-Kennung (`0.1.0+abc1234`), Releases nur
die Nummer (`0.1.0`).

## Aufbau

```
Tempo/
├── api/                 Symfony + API Platform (PHP 8.4), Fachlogik je Kontext unter src/<Kontext>/
├── pwa/                 Vite + React 19 + TypeScript, Handy-App, Bildschirme unter src/screens/{worker,site-foreman,site-manager,subcontractor}
├── office/              Vite + React 19 + TypeScript, Office-App für den PC (PC-Seiten aus TempoVibe), unter /office/
├── docker/              php (PHP-FPM), nginx, postgres – lokale Umgebung
├── deploy/mittwald/     Apache-Dateien und Server-Skript für die Testinstanz
├── docs/                Architekturentscheidungen (adr/), Offline-Konzept (pwa/), Übernahme-Stand (porting-status.md)
├── .github/workflows/   Build, Test und Deploy nach Mittwald
├── compose.yaml         lokale Dienste: nginx, php, database, pwa, office
├── deployment.sh        Deploy und Release über Git
├── VERSION              aktuelle Version (Quelle für API, PWA und dieses README)
└── CLAUDE.md            verbindliche Regeln für alle, die hier entwickeln
```

Ein Origin: nginx liefert lokal `/` als PWA und `/office/` als Office-App aus (je ein Vite-Devserver mit HMR) und
gibt `/api`, `/bundles`, `/_profiler` und `/_wdt` per FastCGI an PHP-FPM weiter. Details: [ADR 0001](docs/adr/0001-monorepo-nginx-php-fpm.md).

## Lokal starten

Voraussetzung ist nur Docker (z. B. OrbStack). PHP und Node laufen in Containern.

```bash
cp .env.example .env            # Werte setzen: APP_SECRET, TOTP_ENCRYPTION_KEY, POSTGRES_PASSWORD (Platzhalter „change-me“ ersetzen)
docker compose up -d            # baut das PHP-Image beim ersten Mal
docker compose exec php composer install
```

Danach:

- PWA: http://localhost:8011 (Port über `HTTP_PORT` in `.env` änderbar)
- Office-App: http://localhost:8011/office/
- API-Doku: http://localhost:8011/api/docs
- Health: http://localhost:8011/api/health

Die Container `pwa` und `office` installieren die npm-Pakete beim Start selbst und starten je einen Vite-Devserver.

Die Office-App ist vom Handy getrennt: eigene App ohne Service Worker, nur deutsch, gleiche Anmelde-API. Bisher gibt
es nur die Anmeldung. Die Testuser (unten) melden sich dort direkt an. Echte Zugänge melden sich beim ersten Mal mit
dem Einmal-Passwort aus dem Brief an und legen sofort ihr eigenes Passwort fest: in der Handy-App oder, wer eine
Office-Rolle hat, auch im Office. Die Anmeldung mit E-Mail-Adresse und zweitem Faktor folgt.

### Datenbank einrichten und Testuser anlegen

Nach dem ersten Start einmal die Migrationen ausführen und die lokalen Testuser anlegen:

```bash
docker compose exec php bin/console doctrine:migrations:migrate -n                       # Schema anlegen
docker compose exec php bin/console tempo:dev:seed-test-users                           # Testuser für alle Rollen
docker compose exec php bin/console tempo:dev:seed-master-data                          # Baustellen, Rollen je Baustelle, Arbeitszeit, Urlaub der Demo
```

`tempo:dev:seed-test-users` lässt sich beliebig oft ausführen und setzt Namen, Rolle, Passwort und Sperre der Testuser
zurück. Mit `--purge-others` löscht es zusätzlich alle anderen Personen samt Konto, Geräten und Briefen. In prod
verweigert der Befehl die Arbeit.

### Lokale Testuser

Erfundene Personen aus TempoVibe `seed.ts`, gleiche Personalnummern. **Passwort überall `baumann1`**, ohne
Passwortwechsel bei der ersten Anmeldung. Anmeldung auf dem Handy mit der Personalnummer, im Office mit der E-Mail
(`vorname.nachname@k-baumann.example`, Geschäftsleitung `gl@k-baumann.example`; die Personalnummer geht auch).

Im Office kommt danach der **2. Faktor** (Code siehe unten unter der Tabelle).

| Personalnummer | Name | Rolle | Bereich | E-Mail (Office) | Passwort |
|---|---|---|---|---|---|
| 1001 | Stefan Brandl | Facharbeiter (`skilled_worker`) | Handy | – | `baumann1` |
| 1003 | Markus Kern | Vorarbeiter (`foreman`) | Handy | – | `baumann1` |
| 1018 | Tobias Lechner | Helfer, Azubi unter 18 (`helper`) | Handy | – | `baumann1` |
| 1002 | Martin Keller | Polier (`site_foreman`) | Handy, Office | `martin.keller@k-baumann.example` | `baumann1` |
| 1012 | Thomas Rieger | Polier (`site_foreman`) | Handy, Office | `thomas.rieger@k-baumann.example` | `baumann1` |
| 1017 | Willibald Bürger | Bauleitung (`site_manager`) | Handy, Office | `willibald.buerger@k-baumann.example` | `baumann1` |
| 1020 | Stefanie Gruber | Oberbauleitung (`senior_site_manager`) | Handy, Office | `stefanie.gruber@k-baumann.example` | `baumann1` |
| 1019 | Anna Weber | Büro / Lohnbuchhaltung (`payroll`) | Office | `anna.weber@k-baumann.example` | `baumann1` |
| 1021 | Sabine Roth | Einkauf (`purchasing`) | Office | `sabine.roth@k-baumann.example` | `baumann1` |
| 1022 | Geschäftsleitung | Geschäftsleitung (`management`) | Office | `gl@k-baumann.example` | `baumann1` |
| 1023 | Thomas Brunner | Administrator (`admin`) | Office | `thomas.brunner@k-baumann.example` | `baumann1` |
| 1009 | Jonas Wimmer | Facharbeiter, **Zugang gesperrt** (zum Testen der Sperre) | – | – | `baumann1` |
| 1008 | Florin Popescu | Helfer **ohne Handy**, kein Konto (PIN folgt) | – | – | – |

Weitere Facharbeiter für die Kolonne: 1004 Andrzej Nowak, 1005 Tomislav Marić, 1006 Peter Huber, 1007 Ali Yılmaz,
1010 Kemal Aydın, 1011 Lukas Berger, 1013 Burak Demir, 1014 Sven Hofmann, 1015 Marco Lehner, 1016 Dragan Petrović.
Jedes Konto hat schon eine E-Mail-Adresse nach dem Muster `vorname.nachname@k-baumann.example` für die kommende
Office-Anmeldung per E-Mail. Nach fünf falschen Passwörtern ist ein Konto 15 Minuten gesperrt; der Befehl hebt das auf.

#### 2. Faktor im Office: der 6-stellige Code

Alle Testuser mit Office-Recht haben denselben festen Schlüssel `JBSWY3DPEHPK3PXP`. Der Code hängt nur von diesem
Schlüssel und der Uhrzeit ab, er gilt 30 Sekunden.

**Lokal:** den aktuellen Code zeigt

```bash
docker compose exec php bin/console tempo:dev:totp-code
```

**Testinstanz (Mittwald):** Dort läuft die API in `prod`, der Befehl verweigert das und die Dev-Pakete fehlen.
Muss er auch nicht: Der Code ist derselbe wie lokal. Also einfach den Befehl oben im lokalen php-Container ausführen
und den Code auf https://tempo-office.p-yt27xz.project.space/office/ eingeben (die Uhr des Rechners muss stimmen).
Voraussetzung: Die Testuser wurden auf der Testinstanz mit `tempo:dev:seed-test-users` angelegt, wie unter
[Datenbank](#datenbank) beschrieben, mit dem `TOTP_ENCRYPTION_KEY` vom Server.

**Bequemer, für beide:** diesen QR-Code einmal mit der Authenticator-App scannen (Google Authenticator, Microsoft
Authenticator, 1Password …). Der Eintrag heißt „Tempo K. Baumann (Testuser)“ und zeigt lokal und auf der Testinstanz
den passenden Code für alle Testuser mit Office-Recht. Scannen geht nicht? Den Schlüssel `JBSWY3DPEHPK3PXP` von Hand
eintragen („Schlüssel manuell eingeben“, zeitbasiert).

<img src="docs/howto/test-users-totp-qr.svg" alt="QR-Code mit dem festen TOTP-Schlüssel der Testuser" width="200" height="200">

Nur für die Testuser. Echte Konten bekommen bei der ersten Office-Anmeldung ihren eigenen Schlüssel mit QR-Code.

### Echter Zugang wie im Go-Live (Brief mit Einmal-Passwort)

So bekommt später jeder Mitarbeiter seinen Zugang: Person anlegen, Brief ausgeben, mit dem Einmal-Passwort anmelden,
als ersten Schritt ein eigenes Passwort festlegen. Wer eine Office-Rolle hat (Büro, Einkauf, Geschäftsleitung, Admin,
Oberbauleitung, Bauleitung, Polier), kann das wahlweise in der App oder im Office tun; das Passwort gilt danach für
beide. Gewerbliche ohne Office-Rolle registrieren sich nur in der App.

```bash
docker compose exec php bin/console tempo:access:create-person 2001 Max Muster          # Person + eingeladenes Konto (--email=… fürs Office)
docker compose exec php bin/console tempo:access:issue-letter 2001                      # Anmeldebrief mit Einmalpasswort
```

- `create-person <Personalnummer> <Vorname> <Nachname>` legt Person und Konto an. Die Personalnummer ist zugleich
  der Benutzername. Optionen: `--role` (Standard `skilled_worker`, z. B. `site_foreman`, `site_manager`),
  `--employment` (`wage_earner`, `salaried`, `apprentice`), `--language` (`de`, `pl`, `ro`, `hr`, `en`, `fr`, `it`) und
  `--email` (Anmeldung im Office).
- `issue-letter <Personalnummer>` gibt den Anmeldebrief mit dem Einmalpasswort aus. Damit meldet sich die Person
  unter http://localhost:8011 zum ersten Mal an. Schritt für Schritt, auch Office und 2. Faktor:
  [docs/howto/first-login.md](docs/howto/first-login.md); Details: [docs/pwa/authentication.md](docs/pwa/authentication.md).

Für die Tests und die PWA danach:

```bash
docker compose exec php bin/console doctrine:migrations:migrate -n --env=test            # Schema der Testdatenbank
docker compose exec php vendor/bin/phpunit                                              # Tests
docker compose exec pwa npm run api:types                                               # API-Typen für die PWA erzeugen
```

Die Testdatenbank muss einmalig vorher mit `bin/console doctrine:database:create --env=test` angelegt werden.

## Wichtige Befehle

| Zweck | Befehl |
|---|---|
| Symfony-Konsole | `docker compose exec php bin/console …` |
| Composer | `docker compose exec php composer …` |
| Tests (PHPUnit) | `docker compose exec php vendor/bin/phpunit` (einmalig vorher `bin/console doctrine:database:create --env=test`) |
| Klick-Tests (Playwright) und Übersetzungen | `docker compose --profile test run --rm e2e` (Stack läuft, Testuser angelegt; [`docs/testing.md`](docs/testing.md)) |
| PWA bauen (Typecheck + Build) | `docker compose exec pwa npm run build` |
| Office-App bauen (Typecheck + Build) | `docker compose exec office npm run build` |
| API-Typen für die PWA erzeugen | `docker compose exec pwa npm run api:types` (Office: `docker compose exec office npm run api:types`) |
| Prod-Build lokal ansehen | `PWA_MODE=prod docker compose up -d nginx` (vorher `npm run build` in `pwa` und `office`) |
| Logs | `docker compose logs -f nginx php pwa office` |

Im PHP-Container gibt es Kurzbefehle: `docker compose exec php bash` öffnet eine Shell im Ordner `api/`, `help` zeigt
alle Befehle (z. B. `c` für die Konsole, `cdmm` für Migrationen, `testdb` und `test` für PHPUnit). Definiert in
[`docker/php/home/.bashrc`](docker/php/home/.bashrc).

Die Typen in `pwa/src/api/generated/` entstehen aus dem OpenAPI-Schema der API. Nicht von Hand ändern, nach
jeder Änderung an der API neu erzeugen.

## App auf dem Handy installieren (auch ohne Netz)

Tempo ist eine PWA. Mitarbeiter installieren sie wie eine App auf dem Home-Bildschirm. Danach startet sie
auch ohne Netz, zum Beispiel auf der Baustelle. Es gibt keinen App Store, installiert wird über den Browser.

**Voraussetzung:** Die App muss über **HTTPS** aufgerufen werden, z. B. die Testinstanz
https://tempo-app.p-yt27xz.project.space/. Beim ersten Öffnen braucht das Handy Netz. Danach ein paar
Sekunden warten, bis die App komplett auf dem Handy liegt.

### iPhone (Safari)

1. Die Adresse in **Safari** öffnen und, wenn verlangt, anmelden.
2. Unten auf **Teilen** tippen (Quadrat mit Pfeil nach oben).
3. **Zum Home-Bildschirm** wählen. Falls nicht sichtbar, in der Liste nach unten scrollen.
4. Name „Tempo“ lassen und **Hinzufügen** tippen. Auf dem Home-Bildschirm erscheint das blaue „K.“.
5. Ab jetzt die App **immer über das Icon** starten, nicht über Safari.

Ab iOS 16.4 geht das auch aus Chrome oder Edge über das Teilen-Menü. Für die gespeicherten Daten zählt
die App auf dem Home-Bildschirm. Safari löscht Daten von Websites, die sieben Tage nicht genutzt wurden.
Für die installierte App gilt das nicht. Darum ist die Installation für Mitarbeiter Pflicht.

### Android (Chrome)

1. Die Adresse in **Chrome** öffnen und, wenn verlangt, anmelden.
2. Chrome zeigt unten **„App installieren“** an. Darauf tippen.
   Falls nicht: oben rechts **⋮** → **App installieren** (bei älteren Versionen **Zum Startbildschirm hinzufügen**).
3. **Installieren** bestätigen. Das blaue „K.“ erscheint auf dem Startbildschirm und in der App-Liste.

Samsung Internet: **Menü** → **Seite hinzufügen zu** → **Startbildschirm**.

### Prüfen, ob es offline geht

1. App einmal mit Netz über das Icon öffnen und kurz warten.
2. **Flugmodus** einschalten.
3. App schließen (aus der App-Übersicht wischen) und über das Icon neu starten.
4. Die App öffnet sich, in der blauen Kopfleiste steht **„offline“**.

### Gut zu wissen

- **Updates** kommen von selbst, ohne App Store. Nach einem Deploy fragt die App beim Start, beim Zurückholen
  aus dem Hintergrund und alle 30 Minuten nach einer neuen Version und lädt sie im Hintergrund. Aktiv wird
  sie nicht mitten in der Arbeit, sondern wenn die App in den Hintergrund geht und nichts in Arbeit ist,
  wenn man auf **„Jetzt aktualisieren“** tippt oder spätestens beim nächsten Neustart der App. Die Version
  steht in der Fußzeile. Details: [docs/pwa/offline.md](docs/pwa/offline.md), Abschnitt 7.
- **Was offline geht:** In dieser ersten Version startet die App ohne Netz und zeigt den Offline-Hinweis.
  Stempeln ohne Netz mit späterem Abgleich ist der nächste Schritt. Wie das funktioniert und wie Konflikte
  vermieden werden, steht in [docs/pwa/offline.md](docs/pwa/offline.md).
- **Website-Daten nicht löschen.** Darin liegen später Stempelungen, die noch nicht gesendet sind.
- **Lokal am Handy testen:** Ein Service Worker läuft nur über HTTPS (oder `localhost`). Die lokale
  Umgebung unter `http://<IP-des-Rechners>:8011` lässt sich am Handy öffnen, aber **nicht offline
  installieren**. Offline-Tests am Handy daher auf der Testinstanz machen oder über einen HTTPS-Tunnel.
- **App-Icons** erzeugt `node scripts/icons.mjs` im Ordner `pwa/` (braucht ImageMagick für die PNG-Dateien).
  Quelle ist die Bildmarke „K.“ aus dem Logo, Farbe Baumann-Blau `#0077c8`.

## Deployment und Versionen

Deployt wird ausschließlich über **GitHub Actions** ([`deploy.yml`](.github/workflows/deploy.yml)).
Erst werden die API (PHPUnit gegen PostgreSQL 17), die PWA und das Office (Typecheck und Build) gebaut. Nur wenn alles
grün ist, kopiert rsync die Pakete nach Mittwald:

- API → `/home/p-yt27xz/html/tempo-api` (danach auf dem Server: `.env.local` ergänzen, Cache, Migrationen)
- PWA → `/home/p-yt27xz/html/tempo-app` (`https://tempo-app.p-yt27xz.project.space`)
- Office → `/home/p-yt27xz/html/tempo-office` (`https://tempo-office.p-yt27xz.project.space/office/`, die Wurzel leitet auf `/office/`)

Ausgelöst wird der Deploy mit [`deployment.sh`](deployment.sh):

```bash
./deployment.sh                         # Testinstanz: main pushen (vorher PHPUnit und PWA-Build)
./deployment.sh -m "Nachricht"          # offene Änderungen vorher committen, dann pushen
./deployment.sh release                 # Release: Patch-Version erhöhen, Commit, Tag vX.Y.Z, Push
./deployment.sh release minor           # … oder minor / major / eine feste Version wie 1.0.0
./deployment.sh --help                  # alle Optionen (--skip-tests, --yes)
```

| Auslöser | Version | Ergebnis |
|---|---|---|
| Push auf `main` | `X.Y.Z+<commit>` | Deploy auf die Testinstanz |
| Tag `vX.Y.Z` (aus `deployment.sh release`) | `X.Y.Z` | Deploy auf die Testinstanz und GitHub-Release |

Die Version steht in der Datei [`VERSION`](VERSION). `deployment.sh release` zieht sie in diesem README
(Badge) und in `pwa/package.json` nach. Ein Tag, das nicht zu `VERSION` passt, bricht die Pipeline ab.
Ein eigenes Prod-System gibt es noch nicht. Der Betrieb ist offen, siehe [CLAUDE.md](CLAUDE.md).

### Secrets und Variablen im Repo

Settings → Secrets and variables → Actions:

| Name | Art | Zweck |
|---|---|---|
| `TEMPO_SSH_PRIVATE_KEY`, `TEMPO_SSH_HOST`, `TEMPO_SSH_USER`, `TEMPO_SSH_PORT` | Secret | Zugang zu Mittwald (wie TempoVibe) |
| `TEMPO_API_DATABASE_URL` | Secret, optional | `DATABASE_URL` für `tempo-api/.env.local`, nur wenn sie dort fehlt oder ein Platzhalter ist |
| `TEMPO_API_URL` | Variable | Adresse der API für PWA und Office (`https://tempo-api.p-yt27xz.project.space`) |

Geheimnisse der API liegen nur in `tempo-api/.env.local` auf dem Server. Was dort von Hand steht, bleibt
erhalten, außer `CORS_ALLOW_ORIGIN` und `DEFAULT_URI`: die setzt der Deploy jedes Mal (Adressen von PWA und Office). Ein Beispiel liegt in [`deploy/mittwald/api/.env.local.example`](deploy/mittwald/api/.env.local.example)
und wird bei jedem Deploy mit kopiert. Details: [ADR 0003](docs/adr/0003-deployment-mittwald.md).

## Datenbank

- **Lokal und CI:** PostgreSQL 17 im Container.
- **Testinstanz:** Supabase-Projekt `tempo-test` (Frankfurt, PostgreSQL 17), Zugriff über den Session-Pooler mit
  TLS. **Nur Testdaten.** Im Free-Plan pausiert Supabase das Projekt nach etwa einer Woche ohne Aktivität. Dann
  meldet `/api/health` den Status `degraded` und bei `database` den Wert `unavailable`. Dann muss das Projekt im
  Supabase-Dashboard wieder gestartet werden.
- **Testdaten auf der Testinstanz:** Das Schema kommt mit jedem Deploy (Migrationen in `post-deploy.sh`). Die Testuser und
  Stammdaten wie lokal legst du einmalig aus dem lokalen php-Container an, mit der `DATABASE_URL` von Supabase und dem
  `TOTP_ENCRYPTION_KEY` aus `tempo-api/.env.local` auf dem Server (sonst passt der 2. Faktor im Office nicht). Die Befehle
  stehen unten. Sie laufen in `APP_ENV=dev`, weil die Testuser in prod abgelehnt werden. Achtung: die Testinstanz ist
  öffentlich erreichbar, die Testuser haben das bekannte Passwort `baumann1`.

  ```bash
  docker compose exec -e APP_ENV=dev -e DATABASE_URL='<DATABASE_URL von Supabase>' -e TOTP_ENCRYPTION_KEY='<aus tempo-api/.env.local>' php bin/console tempo:dev:seed-test-users
  ```

  ```bash
  docker compose exec -e APP_ENV=dev -e DATABASE_URL='<DATABASE_URL von Supabase>' -e TOTP_ENCRYPTION_KEY='<aus tempo-api/.env.local>' php bin/console tempo:dev:seed-master-data
  ```
- Zielschema: `TempoVibe/docs/datenbankschema.sql` (Schemas `se` und `protokoll`, Row Level Security). Es wird
  Kette für Kette als Doctrine-Migration übernommen.

## Wie hier gearbeitet wird

- **[CLAUDE.md](CLAUDE.md)** ist verbindlich: Architektur (DDD, DTO-Resources statt Entities, RLS), fachliche
  Regeln, Sprachen, Datengrundsätze.
- **[docs/pwa/offline.md](docs/pwa/offline.md)** beschreibt Offline-Betrieb, Abgleich und Konfliktvermeidung der PWA.
- **[docs/porting-status.md](docs/porting-status.md)** ist die Checkliste aller Bildschirme und Ketten aus TempoVibe, mit
  den Tabellen je Kette. Reihenfolge: Anmeldung/Zugang → Stunden → Anträge → Disposition → NU → Kosten/Leitung.
- **Aufgaben** stehen in **Beads** (`bd ready`, `bd list`, `bd show tempo-…`), für Mobile, Office, API und Deployment.
  `porting-status.md` bleibt das Inventar der Bildschirme, Beads der Arbeitsstand. Einrichtung und Regeln:
  [docs/beads.md](docs/beads.md).
- **TempoVibe** ist die fachliche Wahrheit und wird nicht verändert.
- Keine Geheimnisse ins Repo (`.env`, `.env.local`, Schlüssel). Vorlagen sind `.env.example` und
  `deploy/mittwald/api/.env.local.example`.
- Keine Namen echter Personen der Firma in Fixtures, Tests oder Beispielen.

### Architekturentscheidungen

- [ADR 0001 – Monorepo, nginx mit PHP-FPM, ein Origin](docs/adr/0001-monorepo-nginx-php-fpm.md)
- [ADR 0002 – Anmeldung mit Konten in der eigenen Datenbank statt OIDC](docs/adr/0002-own-accounts-instead-of-oidc.md)
- [ADR 0003 – Deployment nach Mittwald per GitHub Actions](docs/adr/0003-deployment-mittwald.md)
