# Tempo – die App zum Stundenbuchen (Handy)

Alle Handy-Bildschirme aus dem PDF (Nr. 1–65). Sprache: Mitarbeiter- und NU-Bildschirme in sieben Sprachen
(Globus „DE“ im Kopf), Polier und Bauleiter nur Deutsch (kein Globus).

## Startscreen und Startlogik (`Z-00`)

Die Demo startet mit der Personenwahl (PDF 1). Die echte App startet so:

```mermaid
flowchart TD
  S([App öffnen]) --> Q{Zustand auf dem Handy}
  Q -->|nichts gespeichert| L[Z-01 Anmeldung]
  Q -->|gesperrt| X[Z-05 App gesperrt<br/>Passwort, auch offline]
  Q -->|vom Server abgemeldet| A[Z-06 Handy abgemeldet]
  Q -->|angemeldet| R{Rolle}
  L -->|Erste Anmeldung mit Brief| P[Z-02 Registrierung<br/>Einmal-Passwort → eigenes Passwort →<br/>Datenschutz → Ausweis → Standort → Fertig]
  P -->|Einführung ansehen| I[Z-04 Einführung]
  P -->|Gleich loslegen| R
  I --> R
  L -->|eigenes Passwort| R
  X --> R
  R -->|Mitarbeiter, Vorarbeiter, Azubi| MA[MA-01 Heute]
  R -->|Polier| P1[P-01 Heute]
  R -->|Bauleiter| B1[B-01 Heute]
  R -->|Nachunternehmer-Person| N1[NU-01 Heute]
```

Details: [1 Start und Zugang](01-start-and-access.md).

## Aufbau je Rolle

Jede Rolle hat eine untere Leiste mit fünf (NU: vier) Tabs. Der Kopf ist überall gleich: Logo, Sprache
(nur Mitarbeiter/NU), Hilfe „?“.

| Rolle | Tabs | Startseite | Dokument |
|---|---|---|---|
| Mitarbeiter (auch Vorarbeiter, Azubi) | Stempeln · Einteilung · Konto · Anträge · Mehr | `MA-01` | [02-worker.md](02-worker.md) |
| Polier | Heute · Freigabe (Zähler) · Kolonne · Baustelle · Mehr | `P-01` | [03-site-foreman.md](03-site-foreman.md) |
| Bauleiter | Heute · Freigabe (Zähler) · Urlaub · Baustellen · Mehr | `B-01` | [04-site-manager.md](04-site-manager.md) |
| Nachunternehmer-Person | Heute · Stunden · Nachweise · Mehr | `NU-01` | [05-subcontractor.md](05-subcontractor.md) |

Polier und Bauleiter erreichen die Mitarbeiter-Bildschirme für ihre eigene Zeit über „Mehr → Für mich“
(Polier) bzw. „Meine Zeit“ (Bauleiter).

## Alle Handy-Bildschirme

| Kennung | PDF | Pfad Demo | Bildschirm | Marke |
|---|---|---|---|---|
| – | 1 | `#/` | Als wer möchtest du die App ansehen? (Personenwahl) | [Demo] |
| `Z-01` | – | `/sperre` (TempoVibe neu) | Anmelden (Benutzername = Personalnummer, Passwort) | [Kern] – nicht im PDF, in Tempo schon gebaut |
| `Z-02` | 2 | `#/registrierung` | Registrierung mit Brief (6 Schritte) – PDF zeigt noch E-Mail | [Kern], PDF-Inhalt [Entfällt] |
| `Z-03` | 5 | `#/datenschutz` | Datenschutzhinweise | [Kern] |
| `Z-04` | 6 | `#/intro` | Willkommen (Einführung, 10 Schritte) | [Kern] |
| `Z-05` | 7 | – | Hallo … (PIN) → **App gesperrt (Passwort)**, nur Tempo | [Kern], PIN [Entfällt] |
| `Z-06` | 8 | `#/abgemeldet` | Dieses Handy ist abgemeldet | [Kern] |
| `Z-07` | 3 | `#/hilfe` | Hilfe | [Kern] |
| `Z-08` | 4 | `#/faq` | Häufige Fragen | [Kern] |
| `MA-01` | 9 | `#/ma/heute` | Guten Morgen … (Stempeln) | [Kern] |
| `MA-02` | 10 | `#/ma/standort` | Du bist ca. 400 m von der Baustelle entfernt | [Kern] |
| `MA-03` | 11 | `#/ma/baustelle` | Baustelle wählen | [Kern] |
| `MA-04` | 12 | `#/ma/vergessen` | Stempeln vergessen | [Kern] |
| `MA-05` | 14 | `#/ma/tag/:datum` | Was ist heute angefallen? (Zuschläge, Schritt 1 von 2) | [Kern] |
| `MA-06` | 13 | `#/ma/tag/:datum/pruefen` | Tag prüfen und senden (Schritt 2 von 2) | [Kern], im PDF alter Stand |
| – | 15 | `#/ma/tag/:datum/fahrt` | Fahrt und Verpflegung | [Entfällt] |
| `MA-07` | 16 | `#/ma/gesendet/:datum` | … ist gesendet | [Kern] |
| `MA-08` | 17 | `#/ma/korrektur/:tagId` | Korrektur vom Polier | [Kern] |
| `MA-09` | 18 | `#/ma/einteilung` | Meine Einteilung | [Kern] |
| `MA-10` | 19 | `#/ma/woche` | KW … (Woche und Kalender) | [Kern] |
| `MA-11` | 20 | `#/ma/konto` | Mein Arbeitszeitkonto | [Kern] |
| `MA-12` | 21 | `#/ma/antraege` | Anträge | [Kern] |
| `MA-13` | 22 | `#/ma/urlaub` | Frei nehmen (Urlaub / vom Konto) | [Kern] |
| `MA-14` | 23 | `#/ma/krank` | Krank melden | [Kern] |
| `MA-15` | 24 | `#/ma/arbeitsbefreiung` | Arbeitsbefreiung | [Kern] |
| `MA-16` | 25 | `#/ma/betriebsurlaub` | Betriebsurlaub | [Kern] |
| `MA-17` | 31 | `#/ma/nachweis/:id` | Nachweis nachreichen | [Kern] |
| `MA-18` | 32 | `#/ma/krank/:id` | Meine Krankmeldung | [Kern] |
| `MA-19` | 26 | `#/ma/mitteilungen` | Mitteilungen | [Kern] |
| `MA-20` | 30 | `#/ma/mehr` | Mehr | [Kern] |
| `MA-21` | 27 | `#/ma/geraete` | Meine Geräte | [Kern] |
| `MA-22` | 28 | `#/ma/pin` | **Passwort ändern** (PDF zeigt noch „PIN ändern“) | [Kern] |
| `MA-23` | 29 | `#/ma/ausweis` | Ausweis eintragen (NU-Person) | [Später] |
| `NU-01` | 33 | `#/nu/heute` | Hallo … (Start) | [Später] |
| `NU-02` | 34 | `#/nu/stunden` | Meine Stunden | [Später] |
| `NU-03` | 35 | `#/nu/nachweise` | Nachweise | [Später] |
| `NU-04` | 36 | `#/nu/mehr` | Mehr | [Später] |
| `P-01` | 37 | `#/p/heute` | Servus … (Heute) | [Kern] |
| `P-02` | 38 | `#/p/freigabe` | Freigabe | [Kern] |
| `P-03` | 39 | `#/p/tag/:id` | Tag eines Mitarbeiters | [Kern] |
| `P-04` | 40 | `#/p/tag/:id/korrektur` | Zeit korrigieren | [Kern] |
| `P-05` | 41 | `#/p/vorschlag` | Stempeln vergessen (Vorschläge) | [Kern] |
| `P-06` | 42 | `#/p/freigegeben` | Schon freigegeben | [Kern] |
| `P-07` | 43 | `#/p/ohne-handy` | Stunden ohne Handy | [Kern] |
| `P-08` | 44 | `#/p/ohne-handy/pin/:pid/:datum` | … stimmen die Zeiten? PIN | [Kern] |
| `P-09` | 45 | `#/p/nachtragen` | Zeiten nachtragen | [Kern] |
| `P-10` | 46 | `#/p/helfer` | Helfer und Nachunternehmer | [Kern] |
| `P-11` | 47 | `#/p/ausfall` | Ausfall melden (Schlechtwetter, 01.12.–31.03.) | [Später] |
| `P-12` | 48 | `#/p/kolonne` | Kolonne | [Kern] |
| `P-13` | 49 | `#/p/auswertung` | Baustelle (Stunden Soll/Ist) | [Später] |
| `P-14` | 50 | `#/p/kosten/:baustelle` | Kosten … | [Später], [Doppelt] mit `B-12` |
| `P-15` | 51 | `#/p/mehr` | Mehr | [Kern] |
| `B-01` | 52 | `#/b/heute` | Servus … (Heute) | [Kern] |
| `B-02` | 53 | `#/b/freigabe` | Freigabe | [Kern] |
| `B-03` | 54 | `#/b/tag/:id` | Tag ansehen | [Kern] |
| `B-04` | 55 | `#/b/tag/:id/zurueck` | Zurück an den Polier | [Kern] |
| `B-05` | 56 | `#/b/gegenzeichnen` | Helfer und NU gegenzeichnen | [Kern] |
| `B-06` | 57 | `#/b/vorschlag` | Stempeln vergessen | [Kern], [Doppelt] mit `P-05` |
| `B-07` | 58 | `#/b/urlaub` | Urlaub und Anträge (zur Info) | [Kern] |
| `B-08` | 59 | `#/b/antrag/:id` | Antrag ansehen | [Kern] |
| `B-09` | 60 | `#/b/meine-zeit` | Meine Zeit | [Kern] |
| `B-10` | 61 | `#/b/baustellen` | Baustellen | [Später] |
| `B-11` | 62 | `#/b/baustelle/:id` | Baustelle (Stunden, Kosten, Nachträge) | [Später] |
| `B-12` | 63 | `#/b/kosten/:id` | Kosten … | [Später] |
| `B-13` | 64 | `#/b/nachtrag/:id` | Nachtrag anlegen | [Später] |
| `B-14` | 65 | `#/b/mehr` | Mehr | [Kern] |

Pfade in Tempo: wie in der Demo, aber ohne `#` (BrowserRouter) und mit englischen Ordnern im Code
(`worker`, `site-foreman`, `site-manager`, `subcontractor`).

## Features nach Bereich

| Bereich | Feature | Bildschirme |
|---|---|---|
| Zugang | Anmeldung, eigenes Passwort, sperren/entsperren (offline), Gerät abmelden | `Z-01`, `Z-02`, `Z-05`, `Z-06`, `MA-21` |
| Zugang | Datenschutz (versionierter Rechtstext, bestätigen), Einführung, Hilfe, FAQ | `Z-03`, `Z-04`, `Z-07`, `Z-08` |
| Zeiterfassung | Stempeln (Beginn, Pause, Weiter, Wechsel, Ende), Standortvergleich, Baustelle wählen, offline | `MA-01`–`MA-03` |
| Zeiterfassung | Stempeln vergessen (Vorschlag an den Prüfer) | `MA-04` → `P-05`/`B-06` |
| Tagesabschluss | Zuschläge wählen, Tag prüfen, senden, Status verfolgen | `MA-05`–`MA-07` |
| Korrektur | Korrektur bestätigen oder widersprechen | `MA-08` ← `P-04` |
| Planung | Einteilung heute/morgen, Woche, Kalender | `MA-09`, `MA-10` |
| Konto | Arbeitszeitkonto mit letzten Tagen | `MA-11` |
| Anträge | Urlaub, Frei vom Konto, Krank (ich/Kind), Arbeitsbefreiung, Betriebsurlaub, Nachweis, Rückfrage Krankmeldung | `MA-12`–`MA-18` |
| Mitteilungen | Liste in der App, Push ohne persönliche Details | `MA-19` |
| Freigabe Polier | Liste je Baustelle, Tag ansehen, Zuschläge entscheiden, korrigieren, Sammelfreigabe | `P-02`–`P-06` |
| Ohne App | Stunden ohne Handy + PIN, Zeiten nachtragen, Helfer/NU-Stunden | `P-07`–`P-10` |
| Baustelle | Kolonne, Ausfall, Stunden Soll/Ist, Kosten, Nachträge | `P-11`–`P-14`, `B-10`–`B-13` |
| Freigabe Bauleiter | Freigabe, zurück an Polier, gegenzeichnen, Anträge zur Info, eigene Zeit an OBL | `B-02`–`B-09` |
| NU-Person | stempeln, Stunden, Mindestlohnerklärung, A1, Ausweisstatus | `NU-01`–`NU-04`, `MA-23` |

## Offene Punkte Tempo

Abgeglichen mit TempoVibe; Antworten und Quellen in [tempovibe-check.md](../tempovibe-check.md). Offen bleibt:

1. **„App sperren“** ist eine Ergänzung von Tempo (`authentication.md`), in TempoVibe gibt es nur „Auf diesem Handy
   abmelden“. Beides gehört unter „Mehr → Sicherheit“.
2. **Registrierung von NU-Personen:** Brief (`Z-02`) oder Code über den Polier (`PC-80`)? Benutzername ohne Personalnummer.
3. **Ausweis eintragen (`MA-23`):** in der Demo jeder eigene Mitarbeiter und der Polier – so gewollt?
4. **PIN-Fehlversuche (`P-08`):** in der Demo unbegrenzt; Vorschlag 5 Versuche, dann 15 Minuten.
5. **Nachricht an die Verwaltung vom Handy:** gibt es für den Polier nur am PC (`PC-32`).
6. **Push-Mitteilungen:** in der Demo nicht gebaut.
