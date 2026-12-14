# Übernahme aus TempoVibe – Stand

Inventar aller Bildschirme und Ketten aus TempoVibe (`src/App.tsx`, `src/screens/`, `docs/demo-app.md`),
gruppiert nach Bereich und in der Reihenfolge aus `CLAUDE.md`:

**Anmeldung/Zugang → Stunden-Kette → Anträge → Disposition → NU → Kosten/Leitung**

Abhaken, wenn ein Bildschirm an der API hängt und die Kette im Browser gegen die Demo durchgeklickt ist.
Spalte „Quelle“ = Datei und Komponente in TempoVibe. Pfade in Tempo wie in der Demo, aber ohne `#`
(BrowserRouter). Tabellen beziehen sich auf `TempoVibe/docs/datenbankschema.sql` (Schema `se`, falls nicht anders angegeben).

Legende: `[ ]` offen · `[~]` begonnen · `[x]` fertig und durchgeklickt

Diese Datei ist das **Inventar**. Wer woran arbeitet und was wovon abhängt, steht in **Beads** (`bd ready`,
`docs/beads.md`). Wer ein Issue schließt, hakt die fertigen Bildschirme hier im selben Change ab.
Reihenfolge und Phasen: [`roadmap.md`](roadmap.md). Abgeglichen mit TempoVibe `75c88bf` (09.12.2026).

## Grundgerüst

- [x] Docker (nginx, php, database, pwa), ein Origin, HMR hinter nginx
- [x] Symfony + API Platform, OpenAPI unter `/api/docs`, `GET /api/health`
- [x] PWA (Vite, React 19, React Router, vite-plugin-pwa), Typen aus OpenAPI (`npm run api:types`)
- [x] Rahmen und gemeinsame Bausteine aus `src/components/` (Rahmen, Kopf, Teile, Pc, Icons, Logo) und `styles.css`
  - [x] Office (`tempo-6di.2`, `tempo-c5t`): `Pc.tsx` → `office/src/components/OfficePage.tsx` (Menü links in Gruppen je Recht aus
        `…/auth/me`, „Zu erledigen“, Kopf mit einem Hauptknopf, eine Leiste, Reiter je Hauptpunkt, Warnung vor Ablauf),
        `Controls.tsx` (`Pill`, `Button`, `useToast`, `Tabs`, `download`, `Popover`, `Counter`, `InfoButton`, `TaskList`),
        Menü und Startseite je Rolle in `office/src/navigation.ts`, CSS-Variablen und `.ctable` in `office/src/styles.css`.
        Noch nicht gebaute Seiten zeigen, mit welcher Phase sie kommen (`screens/office/Planned.tsx`). Zahlen im Menü und
        „Zu erledigen“ kommen mit dem Arbeitskorb (`tempo-pl6.9`)
  - [x] Mobile (`tempo-gig`): `Rahmen.tsx` → `Page` mit Menü unten (`components/Menu.tsx`), Menü und Startseite je Bereich in
        `pwa/src/navigation.tsx` (englische Adressen `/worker/…`, `/site-foreman/…`, `/site-manager/…`, `/subcontractor/…`;
        welches Menü, entscheiden die Rechte `app.*` aus `…/auth/me`, ohne `app.*` die Seite `/no-pages`), Kopf mit Hilfe-Link,
        alle Icons, `Teile.tsx` → `Controls.tsx` (`Notice`, `LinkRow`, `Checkmark`, `Done`, `TimeField`, `Choice`, `PinPad`, `Back`,
        `Button` mit `huge`/`medium`), Polier und Bauleitung immer deutsch (Neuladen beim Wechsel der Sprache). Noch nicht gebaute
        Seiten zeigen „Kommt noch“ (`screens/Planned.tsx`), „Mehr“ zeigt bis `tempo-hm8.1` Konto, API, Sperren und Abmelden.
        `ZuschlagInfo` und `BaustelleWahl` kommen mit der Stunden-Kette, `components/Leitung.tsx` mit Phase 2
- [x] Datenbank-Grundlage: Schemas `tempo`/`audit`, Rollen `tempo_app`/`tempo_purge`, Request-Listener für
      `app.person_id`, `app.role`, `app.channel`, `app.reason`, Protokoll-Trigger, RLS für `audit.entry`
      (`docs/database/foundation.md`; Aufzählungen als `text` mit `CHECK` je Tabelle)
- [x] Testgrundlage (`tempo-6di.7`, `docs/testing.md`): Klick-Tests mit Playwright im Dienst `e2e` (Handy- und Office-Anmeldung,
      Menü je Rolle, feste Uhr wie in TempoVibe), Prüfung der Übersetzungen, Fälle aus `rechte.test.ts`/`schutz.test.ts` in PHPUnit.
      Die übrigen Fälle aus TempoVibe kommen mit ihrer Kette
- [x] Fixtures aus `src/domain/seed.ts` (erfundene Personen): `tempo:dev:seed-test-users`, Passwort `baumann1`, nur dev; Baustellen, Rollen je Baustelle, Arbeitszeit und Urlaub: `tempo:dev:seed-master-data` (Stempelungen folgen mit ihren Ketten)
- [x] Stammdaten-Grundlage (API, `tempo-6di.3`): Baustelle, Rollen je Baustelle, Vertretung, Arbeitszeit, Urlaubsanspruch, Einstellungen, Feiertage Bayern (`GET /api/{mobile,office}/public-holidays`); Bildschirme dafür folgen (`/pc/baustellen`, `/pc/mitarbeiter`)

---

## 1. Anmeldung und Zugang

Kette: Brief mit Einmal-Passwort → erste Anmeldung → eigenes Passwort → Gerät bleibt angemeldet
(Geräte-Token) → tägliches Öffnen; PC mit E-Mail, Passwort und zweitem Faktor; Sperre nach 5 Fehlversuchen.

**Tabellen:** `rolle`, `person`, `person_rolle`, `person_rolle_baustelle`, `baustelle` (Grunddaten für Rollen je Baustelle),
`vertretung` (für `se.hat_rolle`), `zugang`, `einladung`, `anmeldecode`, `geraet`, `zweiter_faktor`,
`rechtstext`, `bestaetigung`, `einstellung`, `protokoll.eintrag`

| | Pfad | Bildschirm | Quelle |
|---|---|---|---|
| [~] | `/` | Anmeldung Handy (Benutzername, Passwort; offline über Tresor, `docs/pwa/authentication.md`) – PWA und API fertig, im Browser durchgeklickt (Brief, eigenes Passwort, Polnisch, Sperren, offline anmelden, Gerät vom Büro abgemeldet); auf dem Handy offen | `screens/Anmeldung.tsx` · `Anmeldung` |
| [~] | `/registration` | Registrierung (Einmal-Passwort und eigenes Passwort fertig, PWA und API; Datenschutz, Ausweis, Standort offen) | `screens/Zugang.tsx` · `Registrierung` |
| [~] | `/sperre` | ersetzt durch „App sperren“ + Anmeldung auf `/` (geht offline) | `screens/Zugang.tsx` · `Sperre` |
| [ ] | `/abgemeldet` | Gerät abgemeldet / Zugang gesperrt | `screens/ma/Rest.tsx` · `Abgemeldet` |
| [ ] | `/intro` | Einführung | `screens/ma/Extra.tsx` · `Intro` |
| [ ] | `/datenschutz` | Datenschutz (Rechtstext, versioniert) | `screens/ma/Extra.tsx` · `Datenschutz` |
| [ ] | `/hilfe` | Hilfe, Nachricht an die Verwaltung | `screens/ma/Extra.tsx` · `Hilfe` |
| [ ] | `/faq` | Häufige Fragen (leitet seit 3a167b6 auf `/hilfe` um: Fragen und Einführung in einem Punkt) | `screens/ma/Extra.tsx` · `Faq` |
| [ ] | `/ma/pin` | PIN ändern | `screens/ma/Rest.tsx` · `Pin` |
| [ ] | `/ma/geraete` | Geräte anzeigen und abmelden | `screens/ma/Rest.tsx` · `Geraete` |
| [ ] | `/ma/mehr`, `/p/mehr`, `/b/mehr`, `/nu/mehr` | Menü „Mehr“ (Mitarbeiter: nur Ausweis, Hilfe, Datenschutz, Sicherheit; Sprache über den Globus im Kopf) | `Rest.tsx` · `Mehr`, `Kolonne.tsx` · `PMehr`, `Bauleitung.tsx` · `BMehr`, `nu/Nu.tsx` · `NuMehr` |
| [~] | `/pc` | PC-Anmeldung (E-Mail, Passwort, 2. Faktor, Sperre). Eigene Office-App unter `/office/` (`office/src/screens/Login.tsx`): E-Mail, Passwort, Sperre, 2. Faktor (TOTP mit QR-Code, Wiederherstellungscodes), nur mit Recht `office.use`, eigene Office-Sitzung (`/api/office/auth/*`, Handy bleibt angemeldet, Warnung 2 Min. vor der Abmeldung nach 30 Min., ADR 0005), Protokoll der Anmeldungen. Nach der Anmeldung die Startseite der Rolle (`office/src/navigation.ts`). Fehlt: Einladung per E-Mail-Link (`tempo-6tm.8`) | `screens/pc/Login.tsx` · `PcLogin` |
| [x] | `/pc/admin` | Benutzer, Rollen, technisches Protokoll. Office `/admin` (`office/src/screens/office/Admin.tsx`): Benutzer anlegen, Rolle firmenweit (ab heute, alte Rolle endet gestern), Rollen je Baustelle (nur Anzeige), Zugang sperren (Handy und Office sofort abgemeldet) und entsperren, Brief mit Einmal-Passwort (wird einmal angezeigt; PDF fehlt noch), 2. Faktor zurücksetzen (`tempo-84h`), Protokoll aus `audit.entry` (nur technisch). Dazu Reiter „Rechte je Rolle“ (`/admin/rights`, Matrix aus `tempo.role_permission`, Admin behält `office.use`/`office.admin`). Oberbauleitung und Vertretung setzt die GL (`/management`, Phase 2) | `screens/pc/Leitung.tsx` · `PcAdmin` |
| [x] | `/pc/mitarbeiter` (Teil) → Office `/staff` | Registrierungsbrief erstellen, Zugang sperren (`POST /api/office/staff/{id}/letter`, `…/lock`; entsperren im Admin) | `screens/pc/Personal.tsx` · `PcMitarbeiter` |

Aktionen aus `store.tsx`: `briefErstellen`, `passwortSetzen`, `pinAendern`, `geraetAbmelden`, `zugangSetzen`,
`spracheSetzen`, `introGesehen`, `benutzerRolle`, `rolleJeBaustelle`, `oberbauleitungSetzen`, `vertretungSetzen`, `techLog`.
Fachlogik: `domain/zugang.ts` (Einmal-Passwort, Passwortregeln).

> Klären: Das Einmal-Passwort aus dem Brief (XXXX-XXXX, 14 Tage) hat im Schema keine eigene Tabelle.
> Vorschlag: `se.einladung` mit `gedruckt = true` und `token_hash` = Hash des Einmal-Passworts; `se.anmeldecode`
> (6 Ziffern, 15 Minuten) bleibt für die Anmeldung per Code.

## 2. Stunden-Kette

Kette (demo-app.md, Nr. 1): Mitarbeiter stempelt (auch Baustellenwechsel) und sendet → Polier gibt frei
(Handy oder PC) → Bauleitung gibt frei (Tag eines Poliers) bzw. Oberbauleitung (Tag eines Bauleiters)
→ Lohnbuchhaltung übernimmt → ZEITERF.DAT (55 Zeichen, CRLF, Windows-1252; zweiter Export im Monat = Nachtrag).
Vier-Augen-Regeln setzt der Server durch.

**Tabellen:** `tag`, `tag_statuswechsel`, `stempelung` (+ Sicht `v_stempelung_gueltig`), `zuschlag_art`, `zuschlag`,
`korrektur`, `vergessen_meldung`, `ausfall`, `ausfall_person`, `helfer_eintrag`, `bestaetigung`, `rechtstext`,
`person_arbeitszeit`, `kontobuchung` (+ Sicht `v_kontostand`, SIKOFlex/Mehrstunden), `tag_uebernahme`,
`export`, `export_tag`, `export_zeile`, `export_offen`, `nachtstunden_meldung`, `mitteilung`, `einstellung`, `datei` (Export-Datei)

### 2a Mitarbeiter (Handy)

| | Pfad | Bildschirm | Quelle |
|---|---|---|---|
| [~] | `/ma/heute` | Heute: stempeln (Beginn, Pause, Weiter, Wechsel, Ende, Raucherpause mit einem Tipp), Hinweis „Arbeitsende fehlt“, offline mit Warteschlange. Büro und Einkauf kommen aus dem Office über „Meine Zeit (Stempeln)“ hierher, GL und Admin nicht. Gebaut: `pwa/src/screens/worker/Today.tsx`, Warteschlange `pwa/src/sync/`, API `POST /api/mobile/clock-events`, `…/{id}/undo`, `GET /api/mobile/today` (Kontext `api/src/TimeTracking`). Fehlt: Standortvergleich (Ergebnis immer `none`), Tag prüfen und senden, Zuschläge, „Meine Zeit“ aus dem Office (`tempo-pl6.2`, `tempo-pl6.3`) | `screens/ma/Stempeln.tsx` · `Heute` |
| [ ] | `/ma/standort` | Standortvergleich mit der Baustelle | `screens/ma/Stempeln.tsx` · `Standort` |
| [x] | `/ma/baustelle` | Baustelle wählen / wechseln (`pwa/src/screens/worker/ChooseSite.tsx`; beim Arbeiten als Wechsel). Begründung bei fremder Baustelle kommt mit der Einteilung (Phase 5) | `screens/ma/Stempeln.tsx` · `BaustelleWaehlen` |
| [ ] | `/ma/vergessen` | „Vergessen zu stempeln“ melden | `screens/ma/Stempeln.tsx` · `Vergessen` |
| [ ] | `/ma/tag/:datum`, `/ma/tag/:datum/zuschlaege` | Tagesabschluss Schritt 1: Zuschläge | `screens/ma/Tag.tsx` · `TagAbschluss`, `Zuschlaege` |
| [ ] | `/ma/tag/:datum/pruefen` | Schritt 2: Tag prüfen und senden | `screens/ma/Tag.tsx` · `TagPruefen` |
| [ ] | `/ma/tag/:datum/fahrt` | alte Adresse, zeigt „Tag prüfen“ (`AlteFahrt` in 148106e entfernt) | `screens/ma/Tag.tsx` · `TagPruefen` |
| [ ] | `/ma/gesendet/:datum` | Tag gesendet | `screens/ma/Tag.tsx` · `Gesendet` |
| [ ] | `/ma/korrektur/:tagId` | Korrektur bestätigen oder widersprechen | `screens/ma/Tag.tsx` · `Korrektur` |
| [ ] | `/ma/woche` | Wochenübersicht | `screens/ma/Rest.tsx` · `Woche` |
| [ ] | `/ma/konto` | Konto (Urlaub, SIKOFlex/Mehrstunden) | `screens/ma/Rest.tsx` · `Konto` |

### 2b Polier (Handy und PC)

| | Pfad | Bildschirm | Quelle |
|---|---|---|---|
| [ ] | `/p/heute` | Übersicht Polier | `screens/polier/Freigabe.tsx` · `PHeute` |
| [ ] | `/p/freigabe` | Tage zur Freigabe | `screens/polier/Freigabe.tsx` · `PFreigabe` |
| [ ] | `/p/tag/:id` | Tag ansehen, Zuschläge entscheiden | `screens/polier/Freigabe.tsx` · `PTag` |
| [ ] | `/p/tag/:id/korrektur` | Zeit korrigieren (mit Grund) | `screens/polier/Freigabe.tsx` · `PKorrektur` |
| [ ] | `/p/vorschlag`, `/b/vorschlag` | Meldungen „vergessen“ übernehmen/ablehnen | `screens/polier/Freigabe.tsx` · `PVorschlag` |
| [ ] | `/p/freigegeben` | freigegebene Tage | `screens/polier/Freigabe.tsx` · `PFreigegeben` |
| [ ] | `/p/stunden` | Einstieg „Stunden für andere eintragen“ (ohne Handy, nachtragen, Helfer und NU), neu in 04c3252 | `screens/polier/Kolonne.tsx` · `PStunden` |
| [ ] | `/p/ohne-handy` | Stunden für Mitarbeiter ohne Handy | `screens/polier/Kolonne.tsx` · `POhneHandy` |
| [ ] | `/p/ohne-handy/pin/:pid/:datum` | Bestätigung mit PIN auf dem Handy des Poliers | `screens/polier/Kolonne.tsx` · `PPinBestaetigen` |
| [ ] | `/p/nachtragen` | Zeiten nachtragen (Mitarbeiter bestätigt) | `screens/polier/Kolonne.tsx` · `PNachtragen` |
| [ ] | `/p/helfer` | Helfer- und NU-Stunden eintragen | `screens/polier/Kolonne.tsx` · `PHelfer` |
| [ ] | `/p/ausfall` | Ausfall (Schlechtwetter u. a.) | `screens/polier/Kolonne.tsx` · `PAusfall` |
| [ ] | `/p/kolonne` | Kolonne | `screens/polier/Kolonne.tsx` · `PKolonne` |
| [~] | `/pc/polier` | PC: Übersicht Polier – Office `/site-foreman` (`office/src/screens/office/Overview.tsx`, `GET /api/office/site-foreman/overview`): „Meine Baustellen“ mit Bauleiter, Polier, Soll; „Kolonne heute“ (wer heute auf den eigenen Baustellen gestempelt hat, Stand, Beginn, gearbeitet). Fehlt: Ist, Verbrauch, Vorschau, Kacheln „Zu prüfen“ und „Rückfragen“ (`tempo-pl6.12`), disponiert (Phase 5), Krank-Anrufe | `screens/pc/Leitung.tsx` · `PcPolier` |
| [ ] | `/pc/polier/freigabe` | PC: Freigabe Polier | `screens/pc/Leitung.tsx` · `PcPolierFreigabe` |
| [ ] | `/pc/polier/helfer` | PC: Helfer und NU | `screens/pc/Leitung.tsx` · `PcPolierHelfer` |

### 2c Bauleitung und Oberbauleitung

| | Pfad | Bildschirm | Quelle |
|---|---|---|---|
| [ ] | `/b/heute` | Übersicht Bauleitung | `screens/bau/Bauleitung.tsx` · `BHeute` |
| [ ] | `/b/freigabe` | Freigabe Bauleitung | `screens/bau/Bauleitung.tsx` · `BFreigabe` |
| [ ] | `/b/tag/:id` | Tag ansehen | `screens/bau/Bauleitung.tsx` · `BTag` |
| [ ] | `/b/tag/:id/zurueck` | zurück an den Polier (Grund Pflicht) | `screens/bau/Bauleitung.tsx` · `BZurueck` |
| [ ] | `/b/gegenzeichnen` | Helfer- und NU-Stunden gegenzeichnen | `screens/bau/Bauleitung.tsx` · `BGegenzeichnen` |
| [ ] | `/b/meine-zeit` | eigene Zeit an die Oberbauleitung | `screens/bau/Bauleitung.tsx` · `BMeineZeit` |
| [~] | `/pc/bl` | PC: Übersicht Bauleitung – Office `/site-manager` (`GET /api/office/site-manager/overview`): „Meine Baustellen“, „Auf meinen Baustellen heute“ (Kolonne). Fehlt: Ist-Stunden, „Mein eigener Tag“ an die Oberbauleitung (`tempo-pl6.12`), Krank-Anrufe | `screens/pc/Leitung.tsx` · `PcBl` |
| [ ] | `/pc/bl/freigabe` | PC: Freigabe | `screens/pc/Leitung.tsx` · `PcBlFreigabe` |
| [ ] | `/pc/bl/gegenzeichnen` | PC: Gegenzeichnen | `screens/pc/Leitung.tsx` · `PcBlGegenzeichnen` |
| [ ] | `/pc/bl/widersprueche` | PC: Widersprüche entscheiden | `screens/pc/Leitung.tsx` · `PcBlWidersprueche` |
| [ ] | `/pc/obl` | PC: Tage der Bauleiter (Oberbauleitung) | `screens/pc/Leitung.tsx` · `PcObl` |

### 2d Lohnbuchhaltung und Export

| | Pfad | Bildschirm | Quelle |
|---|---|---|---|
| [ ] | `/pc/stunden` | Stunden übernehmen, Export ZEITERF.DAT, Nachtrag | `screens/pc/Stunden.tsx` · `PcStunden` |
| [ ] | `/pc/nachtstunden` | Nachtstunden-Meldung je Monat (Reiter von `/pc/stunden`) | `screens/pc/Stunden.tsx` · `PcNachtstunden` |
| [ ] | `/pc/mehrstunden` | Mehrstunden Angestellte | `screens/pc/Personal.tsx` · `PcMehrstunden` |

Aktionen aus `store.tsx`: `stempeln`, `wechseln`, `setDemoStandort` (wird echter Standortvergleich), `vergessenMelden`,
`raucherpauseZuruecknehmen`, `zuschlaegeSetzen`, `tagSenden`, `korrekturAntworten`, `zuschlagEntscheiden`,
`zeitKorrigieren`, `polierFreigeben`, `vorschlagEntscheiden`, `zeitenErfassen`, `mitPinBestaetigt`, `helferSpeichern`,
`ausfallMelden`, `bauleitungFreigeben`, `oblFreigeben`, `zurueckAnPolier`, `gegenzeichnen`, `eigenenTagSenden`,
`widerspruchEntscheiden`, `ohneRueckmeldungEntschieden`, `uebernehmen`, `exportErstellen`, `exportZuruecknehmen`,
`nachtMailVersendet`, `mehrBuchen`. Fachlogik auf den Server: `domain/zeit.ts` (Pausen mit automatischem Abzug, Raucherpause,
`SCHICHT_MAX_H`, Feiertage Bayern, Nacht 20–05 Uhr, Konto), `domain/tagstatus.ts` (feste Statusschritte), `domain/aufgaben.ts`
(Arbeitskorb je Rolle), `domain/rechte.ts` und `schutz.ts` (Rechte, `docs/rechte.md`),
`domain/zuschlaege.ts` (BRTV Bau), `domain/lohn.ts` (Monatsübersicht, Export), `domain/sel.ts` (Auswahlen je Rolle).

## 3. Anträge

Ketten (demo-app.md, Nr. 2, 3, 6): **Urlaub** Antrag → Oberbauleitung → Geschäftsführung (2. Stufe) → Abwesenheiten.
**Arbeitsbefreiung** Antrag mit Anlass → Genehmigung unter Vorbehalt → Nachweis nachreichen → Büro „Nachweis gesehen“;
ohne Nachweis Ersatz wählen (Urlaubstag oder unbezahlt). **Betriebsurlaub** Büro legt fest → Mitarbeiter wählt
24./31.12. und stimmt dem Kontoabzug zu. Dazu Krankmeldung, Kind krank, Frei vom Konto.

**Tabellen:** `antrag`, `antrag_schritt`, `antrag_datei`, `datei`, `datei_abruf` (Gesundheitsdaten), `betriebsurlaub`,
`betriebsurlaub_wahl`, `kontobuchung` (+ `v_kontostand`), `person_urlaubsanspruch`, `person_kind`, `vertretung`,
`mitteilung`, `bestaetigung`

| | Pfad | Bildschirm | Quelle |
|---|---|---|---|
| [ ] | `/ma/antraege` | Anträge und Status | `screens/ma/Rest.tsx` · `Antraege` |
| [ ] | `/ma/urlaub` | Urlaub / Frei vom Konto beantragen | `screens/ma/Rest.tsx` · `Urlaub` |
| [ ] | `/ma/krank` | Krankmeldung (Vorab-Meldung, Pflicht-Haken, Anruf beim Vorgesetzten, a86831b), Kind krank; „Gespräch geführt“ bei Polier, Bauleitung und im Office (`components/Krank.tsx`) | `screens/ma/Rest.tsx` · `Krank` |
| [ ] | `/ma/krank/:id` | Rückmeldung gesund / Folgebescheinigung | `screens/ma/Extra.tsx` · `KrankRueckmeldung` |
| [ ] | `/ma/arbeitsbefreiung` | Arbeitsbefreiung mit Anlass | `screens/ma/Extra.tsx` · `Arbeitsbefreiung` |
| [ ] | `/ma/nachweis/:id` | Nachweis nachreichen, Ersatz wählen | `screens/ma/Extra.tsx` · `NachweisNachreichen` |
| [ ] | `/ma/betriebsurlaub` | Wahl 24./31.12., Zustimmung Kontoabzug | `screens/ma/Extra.tsx` · `BetriebsurlaubWahl` |
| [ ] | `/b/urlaub` | Anträge (Bauleitung, Sicht ohne Grund) | `screens/bau/Bauleitung.tsx` · `BUrlaub` |
| [ ] | `/b/antrag/:id` | Antrag entscheiden | `screens/bau/Bauleitung.tsx` · `BAntrag` |
| [ ] | `/pc/bl/antraege` | PC: Urlaub und Anträge | `screens/pc/Leitung.tsx` · `PcBlAntraege` |
| [ ] | `/pc/gl` | PC: Geschäftsleitung, 2. Stufe Urlaub, Vertretung Lohnbüro | `screens/pc/Leitung.tsx` · `PcGl` |
| [ ] | `/pc/abwesenheiten` | Abwesenheiten, Nachweis gesehen, Krankmeldungen „unbestätigt seit 9:00“ / „spät gemeldet“ | `screens/pc/Personal.tsx` · `PcAbwesenheiten` |
| [ ] | `/pc/betriebsurlaub` | Betriebsurlaub festlegen (Reiter von `/pc/abwesenheiten`) | `screens/pc/Personal.tsx` · `PcBetriebsurlaub` |

Aktionen aus `store.tsx`: `antragStellen`, `antragEntscheiden`, `glAntragEntscheiden`, `nachweisHochladen`, `ersatzWaehlen`,
`krankRueckmeldung`, `gespraechGefuehrt`, `betriebsurlaubWaehlen` sowie die Betriebsurlaub- und Abwesenheitsaktionen des Büros.

> Klären (`tempo-hb1`): `CLAUDE.md` sagt „Anträge gehen an die Oberbauleitung“, die Demo-Seiten liegen aber bei der Bauleitung
> (`/b/urlaub`, `/pc/bl/antraege`, Status `bauleitung_ok`; auch `docs/rechte.md` in TempoVibe 75c88bf führt „Anträge“ bei der
> Bauleitung). Vor dem Bau festlegen, wer die 1. Stufe ist.

## 4. Disposition

Kette (demo-app.md, Nr. 4): Person oder Gerät wählen, „+ hier“, „½“ für halbe Tage, „Änderungen senden“ → Mitteilung
in der App. NU mit ungültigen Unterlagen sind rot markiert.

**Tabellen:** `einteilung` (Vorschlag: `von`/`bis`, mehrere je Tag), `termin` (Vorschlag), `helfer_dispo`, `baugeraet`,
`baugeraet_einteilung`, `mitteilung`; `person.berufsschule` (Vorschlag); lesend `baustelle`,
`person`, `nu_unterlage` (Warnung), `antrag` (Abwesenheiten)

| | Pfad | Bildschirm | Quelle |
|---|---|---|---|
| [ ] | `/pc/disposition` | Disposition: Zeitstrahl je Person (Woche, 2 Wochen, Monat, Tag mit Uhrzeiten), Termine, Abwesenheiten, Konflikte; Baustellen × Woche; Helfer, Geräte | `screens/pc/Disposition.tsx` · `PcDisposition`, `screens/pc/Zeitstrahl.tsx` |
| [ ] | `/pc/polier/einteilung` | PC: Einteilung Polier | `screens/pc/Leitung.tsx` · `PcPolierEinteilung` |
| [ ] | `/ma/einteilung` | Einteilung des Mitarbeiters | `screens/ma/Rest.tsx` · `Einteilung` |
| [ ] | `/ma/mitteilungen` | Mitteilungen | `screens/ma/Extra.tsx` · `Mitteilungen` |

Aktionen aus `store.tsx`: `einteilen`, `einteilungSetzen`, `geraetEinteilen`, `terminSpeichern`, `terminLoeschen`, `dispoSenden`,
`mitteilungGelesen`.

> Klären (`tempo-w5f.1`): Der Schema-Vorschlag für Uhrzeiten, Termine und Berufsschule in `TempoVibe/docs/datenbankschema.sql`
> (seit 4ccf8e4) ist nicht abgestimmt.

## 5. Nachunternehmer (NU)

Kette (demo-app.md, Nr. 5): Unterlagen hochladen und prüfen, Ausweis eintragen (ohne Kopie), Mindestlohnerklärung
einmal erinnern → NU-Person unterschreibt in der NU-App.

**Tabellen:** `nu_firma`, `person` (NU-Personen), `nu_unterlage`, `nu_stundensatz` (ohne Protokoll, nur Einkauf/GL),
`ausweis_sichtung`, `entsendung_nachweis`, `mindestlohnerklaerung`, `nu_rechnungsabgleich`, `helfer_eintrag`, `datei`,
`rechtstext`, `bestaetigung`

| | Pfad | Bildschirm | Quelle |
|---|---|---|---|
| [ ] | `/nu/heute` | NU-App: Heute | `screens/nu/Nu.tsx` · `NuHeute` |
| [ ] | `/nu/stunden` | NU-App: Stunden | `screens/nu/Nu.tsx` · `NuStunden` |
| [ ] | `/nu/nachweise` | NU-App: Nachweise, Mindestlohnerklärung | `screens/nu/Nu.tsx` · `NuNachweise` |
| [ ] | `/ma/ausweis` | Ausweis-Sichtung (ohne Kopie) | `screens/ma/Extra.tsx` · `AusweisSichtung` |
| [ ] | `/pc/nu` | Nachunternehmer, Unterlagen, Stundensätze | `screens/pc/Nu.tsx` · `PcNu` |
| [ ] | `/pc/auswertung/nu` | Auswertung Helfer / Nachunternehmer | `screens/pc/Nu.tsx` · `PcAuswertungNu` |

Aktionen aus `store.tsx`: `unterlageSetzen`, `nuPersonAnlegen`, `stundensatzSetzen`, `ausweisEintragen`,
`mindestlohnErinnern`, `mindestlohnUnterschreiben`.

## 6. Kosten und Leitung

**Tabellen:** `baustelle`, `projekt_soll`, `nachtrag`, `mittellohn`, `kostenmonat`, `kosten_monat_summe`,
`eingangsrechnung` (+ Sicht `v_projekt_soll`), `nachricht`, `loeschsperre`, `loeschlauf`, `protokoll.eintrag`;
lesend `tag`/`stempelung` für Ist-Stunden

| | Pfad | Bildschirm | Quelle |
|---|---|---|---|
| [x] | `/pc/baustellen` → Office `/sites` | Baustellen (`tempo-6di.6`, `/api/office/sites…`): anlegen (Kostenstelle 3–5 Ziffern, eindeutig auch gegen das Archiv, Bauleiter Pflicht, Polier oder Vorarbeiter freiwillig, Ortung ja/ohne), Bauleiter und Polier ab heute wechseln, archivieren mit Rückfrage und „Rückgängig“. Offen: Lage aus der Adresse (`✓ (Lage fehlt)`), „erst archivierbar ohne offene Tage“ (Phase 2) | `screens/pc/Baustellen.tsx` · `PcBaustellen` |
| [x] | `/pc/archiv` → Office `/sites/archive` (Reiter) | Baustellenarchiv mit „Wiederherstellen“ | `screens/pc/Baustellen.tsx` · `PcArchiv` |
| [ ] | `/pc/projektkosten` | Projektkosten | `screens/pc/Baustellen.tsx` · `PcProjektkosten` |
| [ ] | `/pc/auswertung/baustelle` | Auswertung je Baustelle | `screens/pc/Auswertung.tsx` · `PcAuswertungBaustelle` |
| [ ] | `/pc/auswertung/mitarbeiter` | Auswertung je Mitarbeiter | `screens/pc/Auswertung.tsx` · `PcAuswertungMitarbeiter` |
| [x] | `/pc/mitarbeiter` → Office `/staff` | Mitarbeiter-Stammdaten (`tempo-6di.5`): anlegen (Personalnummer vom System = Benutzername), Kontakt, Austritt, Kinder, Urlaubsanspruch sofort; Gruppe und Arbeitszeit mit Gültig-ab frühestens ab dem 1. des nächsten Monats; Krankschreibung ab Tag 1 (Recht `staff.sick_note_day_one`). Offen: Brief als PDF/Druck, Liste „Krankschreibung ab Tag 1“ für die Oberbauleitung (`AuTag1Liste`), Urlaubsrest und Kontostand (Phase 4) | `screens/pc/Personal.tsx` · `PcMitarbeiter` |
| [ ] | `/p/auswertung` | Auswertung Polier | `screens/polier/Kolonne.tsx` · `PAuswertung` |
| [ ] | `/p/kosten/:id`, `/b/kosten/:id` | Kosten einer Baustelle (ohne NU-Zeile) | `screens/polier/Kolonne.tsx` · `PKosten` |
| [ ] | `/b/baustellen` | Baustellen der Bauleitung | `screens/bau/Bauleitung.tsx` · `BBaustellen` |
| [ ] | `/b/baustelle/:id` | Baustelle | `screens/bau/Bauleitung.tsx` · `BBaustelle` |
| [ ] | `/b/nachtrag/:id` | Nachtrag anlegen | `screens/bau/Bauleitung.tsx` · `BNachtrag` |

Aktionen aus `store.tsx`: `personAnlegen`, `personAendern`, `ursprungsSollSetzen`, `kostenMonatSetzen`, `rechnungBuchen`,
`mittellohnSetzen`, `nachtragAnlegen`, `nachrichtSenden`, `nachrichtErledigt`.

---

## Nicht übernommen

- `screens/ma/Rest.tsx` · `Demo` und die Knöpfe „Demo – anmelden als …“ in `PcLogin`: nur Demo
- localStorage `stundenerfassung-demo` und `stundenerfassung-handy`: ersetzt durch API und Geräte-Token
