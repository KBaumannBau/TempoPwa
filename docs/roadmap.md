# Gesamtplan: Tempo Mobile, Tempo Office und API

Stand: 11.12.2026 · Referenz: TempoVibe Commit `75c88bf` (09.12.2026)

Dieser Plan ordnet die ganze Übernahme von TempoVibe in Phasen. Er sagt, **in welcher Reihenfolge** gebaut wird
und **warum**. Er ist bewusst grob und ändert sich selten.

| Was | Wo |
|---|---|
| Reihenfolge, Phasen, Abgrenzung MVP | diese Datei |
| Welche Bildschirme es gibt und welche fertig sind | [`porting-status.md`](porting-status.md) (Inventar) |
| Arbeitspakete, Abhängigkeiten, wer dran ist | Beads (`bd ready`, `bd list`), Regeln in [`beads.md`](beads.md) |
| Fachliche Beschreibung der Bildschirme | [`concept/`](concept/README.md) |
| Was sich in TempoVibe geändert hat | [`concept/tempovibe-check.md`](concept/tempovibe-check.md), Abschnitt 1 |

Jede Phase ist in Beads ein Epic, jedes Arbeitspaket ein Kind davon. Fortschritt wird nur in Beads gepflegt, hier
nicht. Ändert sich die Reihenfolge oder der Zuschnitt einer Phase, wird diese Datei angepasst.

## Grundsätze

1. **MVP zuerst:** Phase 1 bis 3 ergeben eine Stundenerfassung, mit der echte Mitarbeiter arbeiten können:
   stempeln, freigeben, übernehmen, ZEITERF.DAT. Alles andere kommt danach.
2. **Entlang der Ketten**, nicht Bildschirm für Bildschirm: Eine Kette ist fertig, wenn sie auf Handy und im Office
   durchgeklickt ist und mit der Demo übereinstimmt (Vorgehen in `CLAUDE.md`).
3. **Server zuerst:** Fachlogik (Zeit, Pausen, Zuschläge, Freigabe, Rechte, Konto, Export) kommt als Domäne nach
   `api/`, mit Tests. Mobile und Office zeigen nur an.
4. **Handy und Office teilen sich die Operationen.** Polier und Bauleitung gibt es in beiden Apps; die Fachlogik
   gibt es nur einmal (ADR 0005, Kanal-Pfade).
5. **Nachunternehmer zuletzt** (Phase 7). Bis dahin gibt es NU-Firmen nur als Liste für die Helfer-Stunden.

## Stand heute (abgeschlossen)

- Docker (nginx, PHP-FPM, PostgreSQL 17, Node), ein Origin, Deploy nach Mittwald bei jedem Push (API, PWA und Office)
- Symfony 8.1 und API Platform 5, Aufbau je Kontext (`api/src/Access`), OpenAPI-Typen für PWA und Office
- **Tempo Mobile:** Anmeldung mit Brief → eigenes Passwort → Gerät bleibt angemeldet (Cookie `tempo_device`),
  App sperren und offline öffnen (Tresor), Sprachen
- **Tempo Office:** eigene App unter `/office/`, Anmeldung mit eigener Sitzung (`/api/office/auth/*`, ADR 0005),
  erste Anmeldung mit Brief auch im Office
- Testuser für alle Rollen (`tempo:dev:seed-test-users`), Beads als Aufgabenliste

Alles andere aus TempoVibe ist offen: Von 88 Zeilen im Inventar sind nur die Anmeldungen begonnen, fertig ist
noch keine.

## Überblick

```mermaid
flowchart LR
  P1[Phase 1<br/>Fundament] --> P2[Phase 2<br/>Stunden-Kette]
  P2 --> P3[Phase 3<br/>Pilot und Go-Live]
  P2 --> P4[Phase 4<br/>Anträge, Krank]
  P4 --> P5[Phase 5<br/>Disposition]
  P2 --> P6[Phase 6<br/>Kosten, Auswertung]
  P3 --> P7[Phase 7<br/>Nachunternehmer]
  P7 -.-> P8[Phase 8<br/>Später]
  classDef mvp fill:#e6f1fa,stroke:#0077c8
  class P1,P2,P3 mvp
```

Phase 4 und 6 können nach Phase 2 parallel laufen; Phase 3 (Go-Live) wartet nicht auf sie.

| Phase | Beads | Inhalt | Mobile | Office | API |
|---|---|---|---|---|---|
| **1 Fundament** | `tempo-6di` | Datenbank mit RLS, Rechte, Rahmen, Stammdaten, Office-Anmeldung | Rahmen | Rahmen, Admin, Mitarbeiter, Baustellen | RLS, Rechte, Stammdaten |
| **2 Stunden-Kette** | `tempo-pl6` | stempeln → Polier → Bauleitung/OBL → Lohnbuchhaltung → ZEITERF.DAT | Mitarbeiter, Polier, Bauleitung | Polier, Bauleitung, OBL, Lohn | Tag, Zeit, Zuschläge, Freigabe, Export |
| **3 Pilot und Go-Live** | `tempo-hm8` | Registrierung komplett, Hilfe, Import, Briefe, Betrieb | Mehr, Hilfe, Datenschutz | Briefe | Löschlauf, Import |
| 4 Anträge | `tempo-a88` | Urlaub, Frei vom Konto, Krankmeldung, Arbeitsbefreiung, Betriebsurlaub | Anträge, Krank | Anträge, Abwesenheiten, GL | Antrag, Dateiablage |
| 5 Disposition | `tempo-w5f` | Zeitstrahl, Termine, Mitteilungen an die Leute | Einteilung | Disposition | Einteilung, Termin |
| 6 Kosten und Auswertung | `tempo-krf` | Projektkosten, Nachträge, Auswertungen, Protokoll | Baustelle, Kosten | Projektkosten, Auswertungen | Kosten |
| 7 Nachunternehmer | `tempo-1d1` | NU-App, Unterlagen, Stundensätze, Ausweis, Mindestlohn | NU-App | Nachunternehmer | NU |
| 8 Später | `tempo-tvj` | E-Mail und Push, PDF, Krankschreibung abrufen | | | |

## Phase 1: Fundament

Ziel: Alles, worauf die Ketten aufbauen. Danach kann das Büro Personen und Baustellen selbst anlegen; die
Konsolenbefehle braucht es nur noch zum Testen.

- **Datenbank-Grundlage** (`tempo-4sr`): Rolle `se_app`, je Anfrage `app.person_id`, `app.rolle`, `app.warum`,
  Protokoll-Trigger, RLS. Gilt für jede spätere Tabelle.
- **Rechte-Modell auf dem Server** (`tempo-6di.1`): TempoVibe hat seit `75c88bf` alle Rechte in einer Tabelle
  (`rechte.ts`, `docs/rechte.md`) und prüft sie auch in den Aktionen (`schutz.ts`). Das wird zu Symfony-Votern mit
  Test je Operation. Vorarbeiter als verantwortlicher Polier nutzt die Polier-Oberfläche (`appRolle`).
- **Rahmen** Mobile (`tempo-gig`) und Office nach dem PC-Seitenmuster (`tempo-6di.2`), Startseite je Rolle (`tempo-c5t`).
- **Stammdaten** (`tempo-6di.3`): Baustelle, Rollen je Baustelle, Arbeitszeit mit „gilt ab“, Feiertage Bayern.
- **Office-Bildschirme für Stammdaten:** Benutzer und Rollen (`tempo-6di.4`), Mitarbeiter mit Registrierungsbrief
  (`tempo-6di.5`), Baustellen mit Archiv (`tempo-6di.6`).
- **Office-Anmeldung fertig** (`tempo-6tm`: E-Mail, TOTP, nur Büro-Rollen) und Office im Deploy (`tempo-xkh`).
- **Testgrundlage** (`tempo-6di.7`): Die Fachlogik-Tests und Klick-Tests von TempoVibe werden zur Vorlage für
  PHPUnit und Playwright (feste Uhr, Vergleichsdatei für ZEITERF.DAT).

## Phase 2: Stunden-Kette

Ziel: Ein Tag geht vom Stempeln bis in die ZEITERF.DAT, auf dem Handy und im Office, mit allen Vier-Augen-Regeln im
Server. Inventar: `porting-status.md`, Abschnitt 2.

| Paket | Beads | baut auf |
|---|---|---|
| Tag und Stempelung, Statusabfolge, Offline-Ereignisse, Zeitlogik (Pausenabzug, Raucherpause, vergessenes Arbeitsende) | `tempo-pl6.1` | Datenbank, Stammdaten |
| Heute stempeln, Baustelle, Standort, Vergessen, Warteschlange | `tempo-pl6.2` | Tag, Rahmen, Baustellen |
| Tagesabschluss: Zuschläge, Tag prüfen, Gesendet, Korrektur, Woche | `tempo-pl6.3` | Stempeln |
| Freigabe Polier (Handy und Office, Sammel-Freigabe) | `tempo-pl6.4` | Tagesabschluss, Rechte, Office-Rahmen |
| Stunden für andere: ohne Handy mit PIN, nachtragen, Ausfall | `tempo-pl6.5`, `tempo-936` | Freigabe Polier |
| Freigabe Bauleitung und Oberbauleitung, Widersprüche, Meine Zeit | `tempo-pl6.6` | Freigabe Polier |
| Helfer- und NU-Stunden, Gegenzeichnen | `tempo-pl6.7` | Freigabe Bauleitung |
| Lohnbuchhaltung: Übernahme, ZEITERF.DAT, Nachtstunden, Mehrstunden, Konto | `tempo-pl6.8` | Freigabe Bauleitung |
| Arbeitskorb („Heute“, „Zu erledigen“, Menüzahlen) und Mitteilungen | `tempo-pl6.9` | Freigabe Polier |

## Phase 3: Pilot und Go-Live (MVP)

Ziel: Erst eine Kolonne, dann alle Mitarbeiter arbeiten mit Tempo.

- Registrierung komplett mit Datenschutz und Standort (`tempo-02j`), Gerät abgemeldet (`tempo-veo`)
- Mehr, Hilfe mit FAQ und Einführung, Passwort ändern, Geräte (`tempo-hm8.1`), Fußzeile (`tempo-2f4`)
- Test auf echten Handys (`tempo-2pf`)
- Personen aus der Lohnbuchhaltung übernehmen (`tempo-9eg`), Briefe für alle ausgeben (`tempo-eqz`)
- ZEITERF.DAT mit der Lohnbuchhaltung bestätigen (`tempo-hm8.2`, Entscheidung)
- Produktivbetrieb auf der On-Prem-VM (`tempo-hm8.3`), Löschfristen und Löschlauf (`tempo-hm8.4`)

## Phase 4: Anträge, Krankmeldung, Abwesenheiten

Inventar: `porting-status.md`, Abschnitt 3. Vorher entscheiden: Wer ist die 1. Stufe bei Anträgen (`tempo-hb1`)?

- Dateiablage für Nachweise (`tempo-a88.1`)
- Urlaub und Frei vom Konto mit zwei Stufen bis zur Geschäftsleitung (`tempo-a88.2`)
- **Krankmeldung nach dem neuen Ablauf** (`tempo-a88.3`): unbestätigt bis zum Anruf, „Gespräch geführt“,
  Krankschreibung ab Tag 1 je Person
- Arbeitsbefreiung mit Nachweis (`tempo-a88.4`), Abwesenheiten und Betriebsurlaub (`tempo-a88.5`)

## Phase 5: Disposition

Inventar: `porting-status.md`, Abschnitt 4. Vorher abstimmen: Schema-Vorschlag aus TempoVibe (Einteilung mit
Uhrzeit, Tabelle `termin`, Berufsschule; `tempo-w5f.1`).

- Disposition im Office mit Zeitstrahl und Baustellen × Woche (`tempo-w5f.2`)
- Termine, „Änderungen senden“, Einteilung und Woche im Handy, Baustellenvorschlag beim Stempeln (`tempo-w5f.3`)

## Phase 6: Baustellen-Kosten, Auswertungen, Leitung

Inventar: `porting-status.md`, Abschnitt 6.

- Projektkosten mit Soll, Nachträgen, Rechnungen und Mittellohn (`tempo-krf.1`)
- Auswertungen je Baustelle und je Mitarbeiter (`tempo-krf.2`)
- Technisches Protokoll und Nachrichten (`tempo-krf.3`)

## Phase 7: Nachunternehmer

Inventar: `porting-status.md`, Abschnitt 5. Offen: Verschlüsselung der NU-Stundensätze, RLS für die Ausweis-Sichtung.

- Anmeldung für NU-Personen (`tempo-1d1.1`), NU-App (`tempo-1d1.2`)
- Nachunternehmer, Unterlagen und Stundensätze im Office (`tempo-1d1.3`), Ausweis-Sichtung (`tempo-1d1.4`)

## Phase 8: Später

Was die Demo noch nicht zeigt (`tempo-tvj`): E-Mail und Push, PDF (Stundenzettel, Nachweis für den Bauherrn),
Abruf der Krankschreibung. Ein SSO-Anbieter kann hinter der Anmelde-Schnittstelle ergänzt werden, ist aber nicht
geplant (ADR 0002).

## Offene Entscheidungen

| Frage | Beads | blockiert |
|---|---|---|
| 1. Stufe bei Anträgen: Bauleitung oder Oberbauleitung? | `tempo-hb1` | Phase 4 |
| ZEITERF.DAT: Format, Nachtrag, Stunden über 9,99 | `tempo-hm8.2` | Go-Live |
| Disposition: Einteilung mit Uhrzeit, Termine, Berufsschule | `tempo-w5f.1` | Phase 5 |
| Betrieb: On-Prem-VM, Domains | `tempo-hm8.3` | Go-Live |
| Aufbewahrung 8 oder 10 Jahre, wer setzt Löschsperren | – (`CLAUDE.md`, offene Punkte) | Löschlauf |
| Fristen und Texte mit „Vorschlag“ oder „rechtlich prüfen“ | – (`CLAUDE.md`, offene Punkte) | Go-Live |
