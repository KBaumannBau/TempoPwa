# ADR 0005: Anmeldung im Office – ein Konto, zwei Anmeldewege

- Status: **angenommen** am 11.12.2026: gleiches Passwort plus 2. Faktor; keine Netz-Prüfung in der App.
  Umgesetzt: Schritte 1–6, 7a, 8 und 9 (11.12.2026). Offen: Schritt 7 (Einladung per E-Mail-Link, tempo-6tm.8).
- Datum: 11.12.2026
- Bezug: ADR 0002 (eigene Konten), ADR 0004 (Geräte-Token), `docs/pwa/authentication.md`, TempoVibe `src/screens/pc/Login.tsx`

## Kontext

Stand im Code:

- Handy (PWA): Brief mit Einmal-Passwort → eigenes Passwort → Geräte-Token im HttpOnly-Cookie `tempo_device`
  (400 Tage, gleitend), `tempo.device` mit **einem aktiven Gerät je Person**.
- Office (`office/`, `/office/`): nutzt **dieselbe** Operation `POST /api/auth/login` mit Benutzername und Passwort.
  Folge: Der Server legt für den PC ein „Gerät“ an und **meldet dabei das Handy ab** (`DeviceRegistrar`).
  Ein Polier, der sich am PC anmeldet, fliegt auf dem Handy raus. Außerdem bleibt der PC wie ein Handy 400 Tage
  angemeldet. Das ist für das Büro nicht tragbar.
- Fachlich gewünscht (TempoVibe, CLAUDE.md, ADR 0002): PC mit **E-Mail**, Passwort, **zweitem Faktor**,
  Sperre nach 5 Fehlversuchen, Passwort-Link per E-Mail, **Abmeldung nach 30 Minuten** ohne Nutzung.
  Das Schema hat dafür `account.email` und `se.zweiter_faktor`.
- Zielarchitektur: Office soll **von außen nicht erreichbar** sein. Das regelt die Infrastruktur (Firewall, VPN,
  Reverse Proxy), nicht die App (siehe unten).

## Optionen

| | A: Gleiche Zugangsdaten, gleiche Sitzung | **B: Ein Konto, zwei Anmeldewege** | C: Getrennte Konten für Handy und Office |
|---|---|---|---|
| Identität | eine Person, ein Konto | eine Person, ein Konto | zwei Konten je Person |
| Passwort | eins | eins (dazu 2. Faktor im Office) | zwei |
| Sitzung | 400 Tage, auch am PC | Handy: Geräte-Token lang; Office: kurze Sitzung, 30 Min. Leerlauf | getrennt |
| Vier-Augen-Prinzip, Protokoll | einfach | einfach, Protokoll zeigt den Kanal | schwierig (wer ist wer?) |
| Sicherheit Office | schwach (kein 2. Faktor, lange Sitzung) | stark | stark, aber Passwort-Wiederverwendung wahrscheinlich |
| Aufwand Support | gering | gering | hoch (zwei Passwörter, zwei Sperren, zwei Briefe) |

## Entscheidung: Option B

**Eine Identität, ein Passwort, zwei Anmeldewege mit eigenen Regeln.** So machen es Microsoft 365, Google
Workspace oder SAP: ein Konto, aber je Zugangsweg eine eigene Sitzungsregel und für den sensiblen Weg ein
zusätzlicher Faktor (Step-up). Getrennte Konten derselben Person gelten als Anti-Pattern, weil Rechte,
Sperren und das Protokoll dann nicht mehr eindeutig an einer Person hängen.

| | Handy (PWA) | Office |
|---|---|---|
| Wer | alle mit App | nur Büro-Rollen (`management`, `payroll`, `purchasing`, `site_manager`, `site_foreman`, `admin` …); Facharbeiter und Helfer nicht |
| Benutzername | Personalnummer | E-Mail-Adresse (`account.email`) |
| Faktoren | Passwort | Passwort + TOTP (Authenticator-App), später Passkey |
| Nachweis | `tempo_device`, 400 Tage gleitend, ein Gerät je Person | `tempo_office`, Sitzungs-Cookie, **30 Min. Leerlauf**, höchstens 10 Std. absolut |
| Mehrere gleichzeitig | nein (neues Handy meldet altes ab) | ja, mehrere PCs; **Handy bleibt angemeldet** |
| Passwort vergessen | neuer Brief | Link per E-Mail (30 Min., einmalig) oder Admin |

Ein neuer Brief oder ein neues Passwort gilt für beide Wege. Sperren des Zugangs sperrt beide.

### „Office von außen nicht erreichbar“ ist Sache der Infrastruktur

Entschieden: Die App prüft **keine Netze**. Ob `/office/` und die Office-Operationen nur aus dem Firmennetz oder
per VPN erreichbar sind, regeln Firewall, VPN oder Reverse Proxy beim Betrieb. Die Domäne kennt nur Konto, Rolle,
Faktoren und Sitzung.

Folge: Solange die Infrastruktur nichts einschränkt, ist die Office-Anmeldung über die API von überall erreichbar,
weil die API für die Handys offen sein muss. Den Schutz tragen dann der 2. Faktor, die kurze Sitzung und die
Rollen-Sperre. Die App hilft der Infrastruktur, indem alle Office-Operationen unter einem eigenen Pfad liegen
(`/api/office/…`); so lässt sich später mit einer Regel im Proxy alles sperren. Operationen, die es nur im Office
gibt (Personal, Export ZEITERF.DAT, Admin), verlangen eine Office-Sitzung, nicht nur die Rolle (Voter prüft Rolle
**und** Kanal).

Wie der Nachweis technisch funktioniert (opaker Token, Sitzung in der Datenbank, Vergleich mit JWT):
`docs/pwa/authentication.md`, Abschnitt 5, „Wie der Nachweis funktioniert“.

## Kanäle in der API (11.12.2026)

Die API ist nach Kanal geschnitten, beide gleich aufgebaut:

| Kanal | Pfad | Anmeldung | Cookie (Pfad) |
|---|---|---|---|
| Handy (Tempo Mobile) | `/api/mobile/…` | `/api/mobile/auth/{login,password,me,logout}` | `tempo_device` (`/api/mobile`), `tempo_registration` (`/api/mobile/auth`) |
| Office | `/api/office/…` | `/api/office/auth/{login,password,me,logout}` | `tempo_office` (`/api/office`), `tempo_office_registration` (`/api/office/auth`) |

Offen und ohne Anmeldung bleiben nur `/api/health` und die Doku `/api/docs`. Neue Fachoperationen kommen in den
Kanal, der sie nutzt (Stempeln unter `/api/mobile/…`, Export unter `/api/office/…`). Jedes Cookie geht nur an seinen
Kanal, ein Browser mit beiden Cookies verwechselt also nichts.

**Operationen, die beide Kanäle brauchen** (z. B. Tag freigeben: Polier am Handy und am PC), gibt es in **beiden**
Kanälen mit eigenem Pfad (`/api/mobile/days/{id}/approve`, `/api/office/days/{id}/approve`). Sie teilen sich DTOs,
Provider/Processor und die Fachlogik (Application/Domain); nur Pfad und gültiges Cookie unterscheiden sich. Einen
eigenen Processor je Kanal gibt es nur, wo der Kanal sich wirklich anders verhält (z. B. die Anmeldung: Gerät gegen
Office-Sitzung). Ohne Kanal bleibt nur, was keine Anmeldung braucht. In der API-Doku heißen die Gruppen
„Mobile Authentication“ und „Office Authentication“, Fachoperationen entsprechend je Kanal. Vorher lag die Handy-Anmeldung unter `/api/auth/*`
und das Geräte-Cookie galt für ganz `/api`.

## Plan

1. ✅ **Fehler behoben:** Das Office legt kein Gerät mehr an. Eigene Operationen `POST /api/office/auth/login`,
   `GET /api/office/auth/me`, `POST /api/office/auth/logout`; `/api/auth/*` bleibt dem Handy (seit 11.12.2026 `/api/mobile/auth/*`, siehe „Kanäle in der API“). Anmeldename vorerst
   weiter die Personalnummer (E-Mail kommt mit Schritt 4). Das Einmal-Passwort wird im Office mit 403
   `register_on_phone` beantwortet (seit Schritt 7a nur noch für Personen ohne Office-Rolle). Passwortprüfung und Sperre teilen sich Handy und Office (`CredentialChecker`).
2. ✅ **Tabelle `tempo.office_session`** (Migration `Version20261211210000`): `id`, `person_id`, `key_hash`,
   `started_at`, `last_activity_at`, `expires_at`, `ended_at`, `end_reason` (`signed_out`, `idle`, `expired`).
   `second_factor_at` kommt mit Schritt 4. Abweichung vom TempoVibe-Schema in der Migration begründet.
3. ✅ **Authenticator** `OfficeSessionAuthenticator` neben `DeviceCookieAuthenticator`; Cookie `tempo_office`
   (`HttpOnly; SameSite=Strict; Path=/api/office`, `Secure` bei HTTPS, ohne `Expires`). Leerlauf (30 Min.) und
   Höchstdauer (10 Std.) prüft der Server, Fehlercode `office_session_expired`. Trennung über den Pfad: Unter
   `/api/office/…` gilt nur `tempo_office`, unter `/api/mobile/…` nur `tempo_device`. So verwechselt ein Browser mit beiden Cookies
   nichts. Die Office-App fragt beim Ablauf den Server und zeigt dann wieder die Anmeldung.
4. ✅ **Anmeldung in zwei Schritten** (Migration `Version20261211235500`): `POST /api/office/auth/login` mit `login`
   (E-Mail, groß/klein egal; die Personalnummer geht weiter, z. B. für den Brief) und Passwort → `secondFactor:
   "required"` bzw. `"setup_required"` + Cookie `tempo_office_second_factor` (10 Min., Pfad `/api/office/auth`) →
   `POST /api/office/auth/second-factor` mit dem TOTP-Code oder einem Wiederherstellungscode → Sitzung
   (`office_session.second_factor_at`). TOTP nach RFC 6238 (SHA-1, 6 Ziffern, 30 s, ±1 Schritt), eigener Code
   (`Totp`), jeder Code nur einmal (`last_used_step`). Einrichtung beim ersten Office-Login: Schlüssel und QR-Code
   (`bacon/bacon-qr-code`, SVG), der erste richtige Code bestätigt, danach 10 Wiederherstellungscodes (nur einmal
   angezeigt, nur als SHA-256 gespeichert, `tempo.recovery_code`). Tabelle `tempo.second_factor` nach
   `se.zweiter_faktor`; das Geheimnis ist mit sodium secretbox verschlüsselt. Der Schlüssel dafür kommt nur aus der
   Umgebungsvariable `TOTP_ENCRYPTION_KEY` (64 Hex-Zeichen, lokal `.env`, auf dem Server `.env.local`, dort einmalig vom
   Deploy erzeugt), getrennt von `APP_SECRET` und nie in der Datenbank. Wird er geändert, sind die gespeicherten
   Schlüssel unlesbar (nur noch Wiederherstellungscodes, sonst setzt der Admin den 2. Faktor zurück). Falsche Codes zählen wie falsche
   Passwörter (`invalid_code`, nach 5 Versuchen 15 Minuten Sperre); ein richtiges Passwort setzt den Zähler im
   Office erst nach dem 2. Faktor zurück. Abgelaufenes Ticket: `second_factor_expired`.
5. ✅ **Rollen-Sperre:** nur mit dem Recht `office.use` (docs/rights.md); sonst 403 `office_not_permitted`.
6. ✅ **Office-App:** E-Mail statt Benutzername, Schritte „Zweiten Faktor einrichten“ (QR-Code, Schlüssel zum
   Abtippen), „Code eingeben“ (oder Wiederherstellungscode), Wiederherstellungscodes mit Download, Warnung
   2 Minuten vor Ablauf mit „Angemeldet bleiben“.
7a. ✅ **Erste Anmeldung mit dem Brief auch im Office (Go-Live, 11.12.2026):** Für Personen mit Office-Rolle
   (Recht `office.use`, nach TempoVibe `pc.nutzen`: Büro-Rollen, Oberbauleitung, Bauleitung, Polier, Admin) ist es
   egal, ob sie sich zum ersten Mal in der App oder im Office mit dem Einmal-Passwort anmelden. Im Office:
   `POST /api/office/auth/login` → `passwordChangeRequired: true` + Cookie `tempo_office_registration`
   (10 Min., Pfad `/api/office/auth`) → `POST /api/office/auth/password` → Konto aktiv, Brief verbraucht,
   danach 2. Faktor einrichten, dann Office-Sitzung. Es entsteht **kein** Gerät; das Handy wird bei der ersten Anmeldung dort mit dem eigenen Passwort
   verknüpft. Gewerbliche ohne Office-Rolle bekommen weiter `register_on_phone`. Gleiche Prüfung wie am Handy
   (`RegistrationCompleter`). Ein Handy-Ticket öffnet das Office nicht und umgekehrt (Kanal im signierten Ticket).
7. **Onboarding Büro-Personal ohne Handy:** Einladung per E-Mail-Link (`invitation.delivery = 'email'`,
   gibt es schon) → Passwort festlegen → TOTP einrichten, alles im Office.
8. ✅ **Protokoll:** `audit.sign_in(person, channel, event, detail)` (SECURITY DEFINER, Port `SignInLog`) schreibt je
   Ereignis einen Eintrag in `audit.entry` (Aktion `SIGN_IN`, Kanal `mobile`/`office`, mit Request-ID): `signed_in`
   (mit `second_factor` `totp`/`recovery_code`), `sign_in_failed` (mit Grund, auch unbekannte Anmeldenamen ohne
   Person), `second_factor_failed`, `second_factor_set_up`, `signed_out`, `session_ended` (`idle`/`expired`).
   Nie Passwörter oder Codes; Spalten auf `_secret` werden wie `_hash` maskiert.
9. ✅ Tests (Unit + API), `docs/pwa/authentication.md`, `porting-status.md`.

## Offen

- Zweiter Faktor: gebaut ist TOTP. Passkey oder Bestätigung in der PWA später; das Schema lässt `kind = 'passkey'` zu.
- ✅ Zurücksetzen des 2. Faktors durch den Admin (Handy und Codes verloren): Office → Benutzer und Rollen
  (`POST /api/office/users/{id}/second-factor/reset`, `tempo-84h`), beendet die Office-Sitzungen (`end_reason = revoked`).
- Netz-Beschränkung für `/office/` und `/api/office/…` beim Betrieb (Infrastruktur, nicht App).
- Sitzungsdauer: 30 Min. Leerlauf, 10 Std. absolut (so umgesetzt, `OfficeSession`)?
- Gemeinsame Operationen (z. B. Freigabe durch den Polier am Handy und am PC): eigener Pfad unter `/api/office/…`
  oder beide Nachweise zulassen? Entscheiden mit der ersten solchen Operation.
