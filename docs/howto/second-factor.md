# Howto: Zweiter Faktor im Office (TOTP und QR-Code)

Wie die Anmeldung im Office mit Authenticator-App abläuft: Einrichtung mit QR-Code, Code bei jeder Anmeldung,
Wiederherstellungscodes, Sperre. Schritt für Schritt für Nutzer: `docs/howto/first-login.md`. Entscheidung: ADR 0005.

## Begriffe

| Begriff | Bedeutung |
|---|---|
| **TOTP** | Time-based One-Time Password (RFC 6238): Die App und der Server rechnen aus demselben Schlüssel und der Uhrzeit alle 30 Sekunden denselben 6-stelligen Code. |
| **TOTP-Schlüssel** | Zufällige 20 Byte je Person, Base32 geschrieben (32 Zeichen). Liegt in der Authenticator-App und verschlüsselt in `tempo.second_factor`. |
| **`otpauth://`-Link** | Enthält Schlüssel, Aussteller („Tempo K. Baumann“) und Konto (E-Mail). Das ist der Inhalt des QR-Codes. |
| **QR-Code** | Bild des Links, damit man den Schlüssel nicht abtippen muss. Erzeugt die API mit `bacon/bacon-qr-code` als SVG; wird nie gespeichert. |
| **`TOTP_ENCRYPTION_KEY`** | Schlüssel in der Umgebung (`.env`, `.env.local`), mit dem die API die TOTP-Schlüssel ver- und entschlüsselt. Nie in der Datenbank. |
| **Wiederherstellungscodes** | 10 Einmal-Codes (`XXXXX-XXXXX`) für den Fall, dass das Handy weg ist. Nur einmal angezeigt, gespeichert nur als SHA-256. |
| **Ticket** | Signiertes Cookie `tempo_office_second_factor` (10 Minuten): „Passwort war richtig“. Erlaubt nur den zweiten Schritt. |

## Überblick

```mermaid
flowchart TD
    A["E-Mail + Passwort<br/>POST /api/office/auth/login"] --> B{"Passwort richtig?"}
    B -- nein --> F1["401 invalid_credentials<br/>Fehlversuch zählt"]
    B -- ja --> C{"Recht office.use?"}
    C -- nein --> F2["403 office_not_permitted"]
    C -- ja --> D{"2. Faktor schon eingerichtet?"}
    D -- nein --> E["Neuen TOTP-Schlüssel erzeugen<br/>verschlüsselt speichern, unbestätigt<br/>QR-Code als SVG bauen"]
    E --> G["secondFactor = setup_required<br/>+ QR-Code + Schlüssel<br/>+ Ticket-Cookie"]
    D -- ja --> H["secondFactor = required<br/>+ Ticket-Cookie"]
    G --> I["Code eingeben<br/>POST /api/office/auth/second-factor"]
    H --> I
    I --> J{"Ticket gültig?"}
    J -- nein --> F3["401 second_factor_expired<br/>neu anmelden"]
    J -- ja --> K{"Code richtig?<br/>TOTP oder Wiederherstellungscode"}
    K -- nein --> F4["401 invalid_code<br/>Fehlversuch zählt<br/>nach 5: 429 Sperre 15 Min."]
    K -- ja --> L{"War es die Einrichtung?"}
    L -- ja --> M["Schlüssel bestätigen<br/>10 Wiederherstellungscodes erzeugen"]
    L -- nein --> N["Office-Sitzung starten<br/>Cookie tempo_office"]
    M --> N
    N --> O["Angemeldet<br/>30 Min. Leerlauf, höchstens 10 Std."]
```

## Einrichtung beim ersten Office-Login

```mermaid
sequenceDiagram
    actor P as Person
    participant H as Handy<br/>Authenticator-App
    participant O as Office-App<br/>(Browser)
    participant A as API
    participant D as Datenbank

    P->>O: E-Mail + Passwort
    O->>A: POST /api/office/auth/login
    A->>D: Konto prüfen, Recht office.use
    A->>A: TOTP-Schlüssel zufällig erzeugen
    A->>A: verschlüsseln mit TOTP_ENCRYPTION_KEY
    A->>D: second_factor speichern (unbestätigt)
    A->>A: otpauth-Link → QR-Code (SVG)
    A-->>O: secondFactor = setup_required, QR-Code, Schlüssel<br/>Cookie tempo_office_second_factor (10 Min.)
    O-->>P: QR-Code anzeigen
    P->>H: QR-Code scannen
    H-->>P: 6-stelliger Code (alle 30 s neu)
    P->>O: Code eintragen
    O->>A: POST /api/office/auth/second-factor {code}
    A->>D: Schlüssel lesen und entschlüsseln
    A->>A: Code nachrechnen (±30 s), Schritt merken
    A->>D: second_factor bestätigen<br/>10 Wiederherstellungscodes (nur Hash)
    A->>D: office_session anlegen, Protokoll SIGN_IN
    A-->>O: Sitzung + recoveryCodes (nur jetzt)<br/>Cookie tempo_office
    O-->>P: Wiederherstellungscodes zeigen, „Als Datei speichern“
```

Wer sich zum ersten Mal mit dem **Brief** im Office anmeldet, legt vorher das eigene Passwort fest
(`POST /api/office/auth/password`); die Antwort darauf ist dieselbe wie oben (`setup_required` mit QR-Code).

Bricht jemand die Einrichtung ab, bleibt der unbestätigte Schlüssel liegen und wird bei der nächsten Anmeldung durch
einen neuen ersetzt. Erst der erste richtige Code macht ihn gültig.

## Jede weitere Anmeldung

```mermaid
sequenceDiagram
    actor P as Person
    participant H as Authenticator-App
    participant O as Office-App
    participant A as API
    participant D as Datenbank

    P->>O: E-Mail + Passwort
    O->>A: POST /api/office/auth/login
    A-->>O: secondFactor = required + Ticket-Cookie
    P->>H: App öffnen
    H-->>P: aktueller Code
    P->>O: Code eintragen
    O->>A: POST /api/office/auth/second-factor {code}
    A->>D: Schlüssel entschlüsseln, Code prüfen
    alt Code richtig und noch nicht benutzt
        A->>D: last_used_step merken, Sitzung anlegen, Protokoll
        A-->>O: Sitzung (Cookie tempo_office)
    else falsch oder schon benutzt
        A->>D: Fehlversuch zählen, Protokoll
        A-->>O: 401 invalid_code (noch n Versuche) bzw. 429 Sperre
    end
```

Handy nicht zur Hand: In der Office-App „Handy verloren? Wiederherstellungscode“ und einen der 10 Codes eingeben.
Jeder Code gilt einmal; die API vergleicht nur den SHA-256-Hash.

## Handy und Codes verloren: Zurücksetzen durch den Admin

Fehlen die Authenticator-App und die Wiederherstellungscodes, setzt der Admin den 2. Faktor zurück: Office →
**Benutzer und Rollen** → Person wählen → **2. Faktor zurücksetzen** (`POST /api/office/users/{id}/second-factor/reset`,
nur mit Recht `office.admin`).

```mermaid
sequenceDiagram
    autonumber
    actor A as Admin (Office)
    participant API as API
    participant DB as Datenbank
    actor P as Person
    A->>API: POST /api/office/users/{id}/second-factor/reset
    API->>DB: second_factor.removed_at, recovery_code.revoked_at
    API->>DB: offene office_session beenden (end_reason = revoked)
    API-->>A: Benutzer ohne 2. Faktor
    P->>API: nächste Office-Anmeldung (E-Mail, Passwort)
    API-->>P: secondFactor = setup_required, neuer QR-Code
```

- Die App am Handy bleibt angemeldet; nur das Office verlangt die neue Einrichtung.
- Nichts wird gelöscht: Faktor und Codes bekommen ein Enddatum, das Protokoll zeigt „2. Faktor entfernt“ mit dem Admin.
- Ist das Handy gestohlen, besser **Zugang sperren**: Das meldet Handy und Office sofort ab.

## Regeln

- **Code nur einmal:** Die API merkt sich den Zeitschritt des letzten Codes (`last_used_step`). Derselbe Code geht
  kein zweites Mal, auch nicht innerhalb der 30 Sekunden.
- **Uhr:** Erlaubt ist ein Schritt Abweichung (±30 Sekunden). Geht die Handy-Uhr falsch, passt kein Code: Uhrzeit
  am Handy automatisch stellen.
- **Fehlversuche:** Passwort und Code teilen sich 5 Versuche, danach 15 Minuten Sperre. Ein richtiges Passwort setzt
  den Zähler im Office erst nach dem richtigen Code zurück, damit ein bekanntes Passwort keine unbegrenzten
  Code-Versuche erlaubt.
- **Ticket:** Zwischen Passwort und Code dürfen höchstens 10 Minuten liegen (`second_factor_expired`).
- **Handy und Office getrennt:** Die Tempo-App am Handy braucht keinen 2. Faktor (Gerät mit eigenem Token). Der
  2. Faktor gilt nur fürs Office.

## Was wo gespeichert ist

```mermaid
flowchart LR
    subgraph Umgebung["Umgebung (.env / .env.local)"]
        K["TOTP_ENCRYPTION_KEY"]
    end
    subgraph DB["Datenbank (Schema tempo)"]
        SF["second_factor<br/>totp_secret (verschlüsselt)<br/>confirmed_at, last_used_step"]
        RC["recovery_code<br/>code_hash (SHA-256)<br/>used_at"]
        OS["office_session<br/>second_factor_at"]
        AU["audit.entry<br/>SIGN_IN-Ereignisse<br/>Schlüssel nur als ***"]
    end
    subgraph App["Authenticator-App (Handy der Person)"]
        TS["TOTP-Schlüssel (Klartext)"]
    end
    K -. entschlüsselt .-> SF
    TS -. gleicher Schlüssel .- SF
```

- Der QR-Code und der Schlüssel im Klartext existieren nur in der einen Antwort bei der Einrichtung und danach in der
  Authenticator-App.
- Wer nur die Datenbank hat, kann keine Codes erzeugen (ohne `TOTP_ENCRYPTION_KEY`). Wer nur den Schlüssel hat,
  ebenfalls nicht.
- `TOTP_ENCRYPTION_KEY` nie ändern und sichern: `docs/howto/first-login.md`, Abschnitt „Schlüssel für den 2. Faktor“.

## Protokoll

Jeder Schritt steht in `audit.entry` (Aktion `SIGN_IN`, Kanal `office`, mit Request-ID):

| Ereignis | Wann |
|---|---|
| `sign_in_failed` | falsches Passwort, kein Office-Recht, unbekannte E-Mail, Sperre |
| `second_factor_set_up` | erster richtiger Code bei der Einrichtung |
| `second_factor_failed` | falscher Code (mit Grund, z. B. `temporarily_locked`) |
| `signed_in` | Sitzung gestartet, mit `second_factor` = `totp` oder `recovery_code` |
| `signed_out` | „Abmelden“ |
| `session_ended` | Leerlauf (`idle`), Höchstdauer (`expired`) oder durch den Admin (`revoked`: Zugang gesperrt, 2. Faktor zurückgesetzt) |

## Lokal ausprobieren

```bash
docker compose exec php bin/console tempo:dev:seed-test-users   # Testuser mit festem Schlüssel JBSWY3DPEHPK3PXP
docker compose exec php bin/console tempo:dev:totp-code          # aktueller Code
```

Einrichtung mit QR-Code sehen: den 2. Faktor eines Testusers löschen (`docs/howto/first-login.md`, „Lokal schnell
testen“) und im Office neu anmelden.

## Code

| Teil | Datei |
|---|---|
| TOTP rechnen und prüfen | `api/src/Access/Domain/Totp.php` |
| Ablauf Einrichtung und Prüfung | `api/src/Access/Application/OfficeSecondFactor.php` |
| Verschlüsselung | `api/src/Access/Infrastructure/Security/SodiumSecretBox.php` |
| QR-Code (SVG) | `api/src/Access/Api/State/OfficeSecondFactorViews.php` |
| Ticket-Cookie | `api/src/Access/Infrastructure/Security/SecondFactorTicketCodec.php` |
| Office-Bildschirme | `office/src/screens/Login.tsx` (`SecondFactor`, `RecoveryCodes`) |
| Tabellen | `api/migrations/Version20261211235500.php` |
