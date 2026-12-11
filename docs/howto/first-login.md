# Howto: Erste Anmeldung (Handy und Office)

Schritt für Schritt: Person anlegen, Brief ausgeben, erste Anmeldung am Handy und im Office mit 2. Faktor.
Hintergrund und Fehlercodes: `docs/pwa/authentication.md`, Office: ADR 0005, Ablauf des 2. Faktors mit Diagrammen:
`docs/howto/second-factor.md`. Alle Befehle laufen im php-Container
(`docker compose exec php …`).

## Überblick

```
Person anlegen ─▶ Brief (Einmal-Passwort, 14 Tage) ─▶ erste Anmeldung ─▶ eigenes Passwort
                                                     ├─ Handy:  Gerät bleibt angemeldet
                                                     └─ Office: 2. Faktor einrichten ─▶ Office-Sitzung (30 Min.)
```

- Ein Konto, ein Passwort für Handy und Office. Die Reihenfolge (erst Handy oder erst Office) ist egal.
- Am Handy meldet man sich mit der **Personalnummer** an, im Office mit der **E-Mail** (die Personalnummer geht dort
  auch, z. B. für die erste Anmeldung mit dem Brief).
- Ins Office kommt nur, wer das Recht `office.use` hat (Büro-Rollen, Oberbauleitung, Bauleitung, Polier, Admin;
  `docs/rights.md`). Gewerbliche ohne dieses Recht melden sich nur am Handy an.

## 1. Person anlegen

Im Office unter **Personal › Mitarbeiter** (`/office/staff`, Lohnbuchhaltung, kaufmännische Leitung, Geschäftsleitung): „+ Mitarbeiter
anlegen“, dann im Reiter „App-Zugang“ „Registrierungsbrief erstellen“. Die Personalnummer vergibt das System. Der Administrator
kann das auch unter „Benutzer und Rollen“ (mit eigener Personalnummer).

Ohne Office, per Befehl:

```bash
docker compose exec php bin/console tempo:access:create-person 1001 Stefan Maurer --role=skilled_worker
docker compose exec php bin/console tempo:access:create-person 1019 Anna Weber --role=payroll --employment=salaried --email=anna.weber@k-baumann.example
```

| Option | Werte | Standard |
|---|---|---|
| `--role` | Rollen-Schlüssel, z. B. `skilled_worker`, `site_foreman`, `site_manager`, `payroll`, `admin` | `skilled_worker` |
| `--employment` | `wage_earner`, `salaried`, `apprentice` | `wage_earner` |
| `--language` | `de`, `pl`, `ro`, `hr`, `en`, `fr`, `it` | `de` |
| `--email` | E-Mail für die Office-Anmeldung (nur bei Office-Rollen nötig) | keine |

Das Konto steht danach auf `invited`, ein Passwort gibt es noch nicht.

## 2. Brief ausgeben

```bash
docker compose exec php bin/console tempo:access:issue-letter 1001
```

Ausgabe: Benutzername, **Einmal-Passwort** (Format `XXXX-XXXX`) und „gültig bis“ (14 Tage). Das Einmal-Passwort
kommt per Post zur Person. Ein neuer Brief macht ältere Briefe und das bisherige Passwort ungültig; so geht auch
„Passwort vergessen“, bis der Link per E-Mail kommt (`tempo-6tm.8`).

## 3a. Erste Anmeldung am Handy

1. App öffnen (lokal `http://localhost:8011`, auf dem Handy installieren: README).
2. Personalnummer und Einmal-Passwort eingeben.
3. Eigenes Passwort festlegen: mindestens 8 Zeichen, mindestens ein Buchstabe und eine Ziffer, nicht das
   Einmal-Passwort und nicht die Personalnummer.
4. Fertig. Das Handy bleibt angemeldet (Cookie `tempo_device`) und öffnet sich danach auch offline.

Ein Handy je Person: Wer sich auf einem zweiten Handy anmeldet, meldet das erste ab.

## 3b. Erste Anmeldung im Office

Nur mit dem Recht `office.use`, sonst kommt „Mit dem Einmal-Passwort aus dem Brief geht deine erste Anmeldung nur in
der App auf dem Handy“.

1. Office öffnen (lokal `http://localhost:8011/office/`).
2. **Personalnummer** und Einmal-Passwort eingeben (die E-Mail geht hier auch, wenn sie hinterlegt ist).
3. Eigenes Passwort festlegen (Regeln wie am Handy).
4. **Zweiten Faktor einrichten:** Eine Authenticator-App auf dem Handy öffnen (z. B. Microsoft Authenticator,
   Google Authenticator), neues Konto hinzufügen, den QR-Code scannen oder den Schlüssel abtippen. Den 6-stelligen
   Code aus der App eintragen.
5. Die **10 Wiederherstellungscodes** sicher aufbewahren („Als Datei speichern“). Sie werden nur dieses eine Mal
   angezeigt. Haken setzen, „Weiter“.
6. Angemeldet. Das Handy (Tempo-App) bleibt dabei angemeldet; es wird bei der ersten Anmeldung dort mit dem eigenen
   Passwort verknüpft.

Wer sich zuerst am Handy registriert hat, meldet sich im Office mit E-Mail und eigenem Passwort an und landet direkt
bei Schritt 4.

## 4. Jede weitere Anmeldung im Office

1. E-Mail und Passwort.
2. Code aus der Authenticator-App (jeder Code gilt nur einmal, alle 30 Sekunden ein neuer).
   Handy nicht da? „Handy verloren? Wiederherstellungscode“ und einen der Codes eingeben (gilt ebenfalls nur einmal).
3. Nach 30 Minuten ohne Aktivität meldet das Office ab, spätestens nach 10 Stunden. 2 Minuten vorher kommt eine
   Warnung mit „Angemeldet bleiben“.

## Lokal schnell testen (nur dev)

```bash
docker compose exec php bin/console tempo:dev:seed-test-users   # 23 Testuser, Passwort baumann1, aktiv
docker compose exec php bin/console tempo:dev:totp-code          # aktueller Code des 2. Faktors
```

- Handy: Personalnummer (z. B. `1001`) und `baumann1`.
- Office: E-Mail (z. B. `anna.weber@k-baumann.example`, Geschäftsleitung `gl@k-baumann.example`) und `baumann1`,
  dann der Code aus `tempo:dev:totp-code`. Die Testuser mit Office-Recht haben den festen Schlüssel
  `JBSWY3DPEHPK3PXP`; den kann man auch einmal in eine Authenticator-App eintragen.
- Die erste Einrichtung des 2. Faktors ausprobieren: den Faktor eines Testusers löschen, dann neu anmelden:

  ```bash
  docker compose exec php bin/console dbal:run-sql "DELETE FROM tempo.second_factor WHERE person_id = (SELECT id FROM tempo.person WHERE personnel_number = '1019')"
  ```

  `tempo:dev:seed-test-users` stellt den festen Schlüssel wieder her.
- Die erste Anmeldung mit dem Brief ausprobieren: `tempo:access:issue-letter 1019` und mit dem Einmal-Passwort anmelden.

## Wenn es klemmt

| Meldung | Ursache | Was tun |
|---|---|---|
| „E-Mail oder Passwort stimmt nicht. Noch n Versuche …“ | falsches Passwort | nach 5 Fehlversuchen 15 Minuten Sperre |
| „Zu viele falsche Versuche … gesperrt bis …“ | 5 falsche Passwörter oder Codes | warten; Passwort und Code teilen sich die Versuche |
| „Das Einmal-Passwort ist abgelaufen“ | Brief älter als 14 Tage | neuen Brief ausgeben (`issue-letter`) |
| „Die Anmeldung mit dem Brief ist abgelaufen“ | mehr als 10 Minuten zwischen Brief und eigenem Passwort | noch einmal mit dem Einmal-Passwort anmelden |
| „Das Office ist für deine Rolle nicht freigegeben“ | kein Recht `office.use` | App auf dem Handy nutzen, oder Rolle prüfen |
| „Der Code stimmt nicht“ | falscher oder schon benutzter Code, Uhr des Handys falsch | nächsten Code abwarten; Uhrzeit des Handys automatisch stellen |
| „Die Anmeldung hat zu lange gedauert“ | mehr als 10 Minuten zwischen Passwort und Code | neu anmelden |
| „Dein Zugang ist gesperrt“ | Konto gesperrt | Lohnbuchhaltung bzw. Admin |
| Handy und Wiederherstellungscodes verloren | – | Admin setzt den 2. Faktor zurück (kommt mit den Admin-Seiten) |
| Richtiger Code wird immer abgelehnt, im Log „TOTP key cannot be decrypted“ | `TOTP_ENCRYPTION_KEY` wurde geändert | alten Schlüssel zurück, sonst Wiederherstellungscode bzw. Admin setzt den 2. Faktor zurück |

## Schlüssel für den 2. Faktor (`TOTP_ENCRYPTION_KEY`)

Die TOTP-Schlüssel der Personen liegen verschlüsselt in der Datenbank (`tempo.second_factor`). Der Schlüssel dazu
steht **nicht** in der Datenbank, sondern nur in der Umgebung, getrennt von `APP_SECRET`:

| Wo | Datei | Wer legt ihn an |
|---|---|---|
| lokal | `.env` im Wurzelordner (über `compose.yaml` an den php-Container) | man selbst: `openssl rand -hex 32` |
| Tests, CI | `api/.env.test`, `.github/workflows/deploy.yml` | fester Testwert, nicht geheim |
| Mittwald | `tempo-api/.env.local` | der Deploy (`post-deploy.sh`), einmalig, danach nie wieder |

Regeln:

- 64 Hex-Zeichen (32 Byte). Ein Platzhalter wie `change-me` wird abgelehnt, die API startet dann nicht.
- **Nicht ändern.** Mit einem anderen Schlüssel kann die API die gespeicherten TOTP-Schlüssel nicht mehr lesen;
  dann helfen nur noch die Wiederherstellungscodes oder das Zurücksetzen durch den Admin.
- **Sichern** (Passwort-Tresor der IT): Wer die Datenbank auf einem anderen Server wiederherstellt, braucht denselben
  Schlüssel.
- `APP_SECRET` darf sich ändern, ohne dass der 2. Faktor leidet.
- Lokal nach einem neuen Schlüssel einfach `tempo:dev:seed-test-users` ausführen, das verschlüsselt die Testschlüssel neu.

Jede Anmeldung, jeder Fehlversuch, die Einrichtung des 2. Faktors, Abmeldung und Ende der Sitzung stehen mit Kanal
im Protokoll (`audit.entry`, Aktion `SIGN_IN`).
