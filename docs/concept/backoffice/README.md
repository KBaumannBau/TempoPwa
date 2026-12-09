# Backoffice – die Desktop-App (PC)

Alle PC-Bildschirme aus dem PDF (Abschnitt „PC: Büro und Leitung“, Nr. 66–92), abgeglichen mit TempoVibe 4e7da8a
(`screens/pc/*`, Rollen und Menüs aus `components/Pc.tsx`). Breite 1440 px, Seitenleiste
links (dunkel), Inhalt rechts. Sprache nur Deutsch.

## Startscreen und Startlogik

```mermaid
flowchart TD
  S([PC-Adresse öffnen]) --> A{Sitzung?}
  A -->|nein| L[PC-01 Anmelden<br/>E-Mail + Passwort]
  A -->|ja| R
  L -->|5 Fehlversuche| SP[15 Min. gesperrt]
  L -->|ok| R{Rolle firmenweit}
  R -->|Personal / HR / Lohn| H[PC-10 Stunden]
  R -->|Oberbauleitung| O[PC-50 Tage der Bauleiter]
  R -->|Bauleiter| B[PC-40 Übersicht Bauleiter]
  R -->|Polier| P[PC-30 Übersicht Polier]
  R -->|Einkauf| E[PC-80 Nachunternehmer]
  R -->|Geschäftsleitung| G[PC-90 Übersicht Geschäftsleitung]
  R -->|Administrator| AD[PC-03 Benutzer und Rollen]
```

„Nach der Anmeldung öffnet sich die Seite deiner Rolle.“ (PDF 66). Zuordnung aus `pcStart` in TempoVibe.

Gewerbliche Mitarbeiter melden sich hier **nicht** an, sondern in der Handy-App.

Details: [1 Anmeldung, Rahmen, Administrator](01-login-and-admin.md).

## Rollen und Menüs

Die Seitenleiste zeigt je Rolle andere Einträge (aus den Screenshots abgelesen). ✓ = im Menü, (✓) = Unterpunkt.

| Menüeintrag | Bildschirm | Lohn | OBL | BL | Polier | Einkauf | GL | Admin |
|---|---|---|---|---|---|---|---|---|
| Übersicht Geschäftsleitung | `PC-90` | | | | | | ✓ | |
| Tage der Bauleiter | `PC-50` | | ✓ | | | | | |
| Übersicht | `PC-30` / `PC-40` | | | ✓ | ✓ | | | |
| Freigabe | `PC-31` / `PC-41` | | | ✓ | ✓ | | | |
| Gegenzeichnen | `PC-42` | | | ✓ | | | | |
| Widersprüche | `PC-43` | | | ✓ | | | | |
| Urlaub und Anträge | `PC-44` | | | ✓ | | | | |
| Einteilung (nur lesen) | `PC-32` | | | | ✓ | | | |
| Helfer und NU | `PC-33` | | | | ✓ | | | |
| Stunden | `PC-10` | ✓ | | | | | ✓ | |
| Nachtstunden | `PC-11` | (✓) | | | | | (✓) | |
| Mitarbeiter | `PC-20` | ✓ | | | | | ✓ | |
| Mehrstunden Angestellte | `PC-21` | (✓) | | | | | (✓) | |
| Baustellen | `PC-60` | ✓ | ✓ | | | ✓ | ✓ | |
| Projektkosten | `PC-62` | (✓) | (✓) | ✓ | | (✓) | (✓) | |
| Baustellenarchiv | `PC-61` | (✓) | (✓) | | | (✓) | (✓) | |
| Disposition | `PC-70` | ✓ | ✓ | ✓ | | ✓ | ✓ | |
| Nachunternehmer | `PC-80` | ✓ | ✓ | | | ✓ | ✓ | |
| Abwesenheiten | `PC-24` | ✓ | | | | | ✓ | |
| Betriebsurlaub | `PC-25` | (✓) | | | | | (✓) | |
| Auswertung je Baustelle | `PC-63` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | |
| je Mitarbeiter | `PC-22` | (✓) | | | | | (✓) | |
| Helfer / Nachunternehmer | `PC-81` | (✓) | | | | (✓) | (✓) | |
| Benutzer und Rollen | `PC-03` | | | | | | | ✓ |

Abkürzungen: Lohn = Personal / HR / Lohn, OBL = Oberbauleitung, BL = Bauleiter, GL = Geschäftsleitung.

**Lesen und schreiben** (aus dem TempoVibe-Code):

| Bereich | bedienen | nur lesen |
|---|---|---|
| Disposition `PC-70` | Oberbauleitung, Bauleiter | Lohn, Einkauf, GL |
| Nachunternehmer `PC-80` | Einkauf, GL (mit Stundensätzen) | Lohn, OBL (ohne Stundensätze) |
| Baustellen `PC-60`, Archiv `PC-61` | alle mit Menüzugang (Lohn, OBL, Einkauf, GL) | – |
| Projektkosten `PC-62` | Ursprungs-Soll: GL, OBL, Lohn · Nachträge: Bauleiter, GL · Monat abschließen (Lohnwert), Mittellohn, Rechnungen: Lohn, GL, Einkauf | Bauleiter nur eigene Baustellen |
| Auswertung je Baustelle `PC-63` | – | alle; Link auf Stundenzettel nur für die Verwaltung |

Weitere Regeln: Stundensätze der Nachunternehmer sehen nur Einkauf und GL. Die Buchhaltung sieht per Vertretung die Seiten von
Personal / HR / Lohn (`PC-90`) – eine Rolle „Buchhaltung“ gibt es in TempoVibe aber nicht **[Klären]**.

Polier und Bauleiter haben unten zusätzlich [Auf dem Handy ansehen] (→ Handy-Startseite) und [Abmelden].

## Alle PC-Bildschirme

| Kennung | PDF | Pfad Demo | Bildschirm | Rolle im PDF | Marke | Dokument |
|---|---|---|---|---|---|---|
| `PC-01` | 66 | `#/pc` | Anmelden | – | [Kern] | [01](01-login-and-admin.md) |
| `PC-03` | 82 | `#/pc/admin` | Benutzer und Rollen | Admin | [Kern] | [01](01-login-and-admin.md) |
| `PC-10` | 67 | `#/pc/stunden` | Stunden Monat (Übernahme, Export ZEITERF.DAT) | Lohn | [Kern] | [02](02-payroll-and-staff.md) |
| `PC-11` | 68 | `#/pc/nachtstunden` | Nachtstunden Monat | Lohn | [Kern] | [02](02-payroll-and-staff.md) |
| `PC-20` | 69 | `#/pc/mitarbeiter` | Mitarbeiter-Stammdaten | Lohn | [Kern] | [02](02-payroll-and-staff.md) |
| `PC-21` | 70 | `#/pc/mehrstunden` | Mehrstunden Angestellte | Lohn | [Kern] | [02](02-payroll-and-staff.md) |
| `PC-22` | 79 | `#/pc/auswertung/mitarbeiter` | Übersicht je Mitarbeiter (Stundenzettel, Konto) | Lohn | [Kern] | [02](02-payroll-and-staff.md) |
| `PC-24` | 71 | `#/pc/abwesenheiten` | Abwesenheiten | Lohn | [Kern] | [02](02-payroll-and-staff.md) |
| `PC-25` | 72 | `#/pc/betriebsurlaub` | Betriebsurlaub festlegen (+ Feiertage) | Lohn | [Kern] | [02](02-payroll-and-staff.md) |
| `PC-30` | 84 | `#/pc/polier` | Übersicht Polier | Polier | [Kern] | [03](03-approval.md) |
| `PC-31` | 85 | `#/pc/polier/freigabe` | Freigabe Polier | Polier | [Kern] | [03](03-approval.md) |
| `PC-32` | 86 | `#/pc/polier/einteilung` | Einteilung (lesen) + Nachricht an die Verwaltung | Polier | [Kern] | [05](05-disposition.md) |
| `PC-33` | 87 | `#/pc/polier/helfer` | Helfer und Nachunternehmer | Polier | [Kern] | [03](03-approval.md) |
| `PC-40` | 88 | `#/pc/bl` | Übersicht Bauleiter | BL | [Kern] | [03](03-approval.md) |
| `PC-41` | 89 | `#/pc/bl/freigabe` | Freigabe Bauleiter | BL | [Kern] | [03](03-approval.md) |
| `PC-42` | 90 | `#/pc/bl/gegenzeichnen` | Gegenzeichnen | BL | [Kern] | [03](03-approval.md) |
| `PC-43` | 91 | `#/pc/bl/widersprueche` | Widersprüche | BL | [Kern] | [03](03-approval.md) |
| `PC-44` | 92 | `#/pc/bl/antraege` | Urlaub und Anträge (zur Info) | BL | [Kern] | [03](03-approval.md) |
| `PC-50` | 83 | `#/pc/obl` | Tage der Bauleiter, Anträge entscheiden | OBL | [Kern] | [03](03-approval.md) |
| `PC-60` | 73 | `#/pc/baustellen` | Baustellen | OBL | [Kern] | [04](04-sites-and-costs.md) |
| `PC-61` | 74 | `#/pc/archiv` | Baustellenarchiv | OBL | [Kern] | [04](04-sites-and-costs.md) |
| `PC-62` | 75 | `#/pc/projektkosten` | Projektkosten: Soll und Ist | OBL | [Später] | [04](04-sites-and-costs.md) |
| `PC-63` | 78 | `#/pc/auswertung/baustelle` | Auswertung je Baustelle | OBL | [Später] | [04](04-sites-and-costs.md) |
| `PC-70` | 76 | `#/pc/disposition` | Disposition | OBL | [Kern] | [05](05-disposition.md) |
| `PC-80` | 77 | `#/pc/nu` | Nachunternehmer | Einkauf | [Später] | [06](06-subcontractors.md) |
| `PC-81` | 80 | `#/pc/auswertung/nu` | Auswertung Helfer und Nachunternehmer | Einkauf | [Später] | [06](06-subcontractors.md) |
| `PC-90` | 81 | `#/pc/gl` | Übersicht Geschäftsleitung | GL | [Kern] (Urlaub 2. Stufe), Rest [Später] | [07](07-management.md) |

Bausteine (Tabellen, Kennzahl-Kacheln, Filter, Ampel …): [08-components.md](08-components.md).

## Features nach Bereich

| Bereich | Feature | Bildschirme |
|---|---|---|
| Zugang | Anmeldung, Sperre, Rollen firmenweit und je Baustelle, Einladung, Zugang sperren, technisches Protokoll | `PC-01`, `PC-03`, `PC-20` |
| Freigabe | Polier → Bauleiter → (OBL für Bauleiter-Tage), Gegenzeichnen, Widersprüche | `PC-30`–`PC-33`, `PC-40`–`PC-43`, `PC-50` |
| Lohn | Übernahme je Monat, Export ZEITERF.DAT + Nachtrag, Nachtstunden-Mail, Stundenzettel | `PC-10`, `PC-11`, `PC-22` |
| Personal | Stammdaten mit Gültigkeit, Arbeitszeitmodell, Urlaubsanspruch, Kinder, App-Zugang; Mehrstunden Angestellte | `PC-20`, `PC-21` |
| Abwesenheiten | Übersicht Krank/Urlaub/Befreiung, Nachweise prüfen, von Hand eintragen, Betriebsurlaub, Feiertage | `PC-24`, `PC-25` |
| Anträge | OBL entscheidet, GL 2. Stufe Urlaub, BL zur Info | `PC-50`, `PC-90`, `PC-44` |
| Baustellen | Stammdaten, Zuordnung BL/Polier/Vorarbeiter, Ortung, Archiv | `PC-60`, `PC-61` |
| Kosten | Ursprungs-Soll, Nachträge, Ist je Monat, Rechnungen, Ampel | `PC-62` |
| Auswertung | je Baustelle (Tendenz mit Disposition), je Mitarbeiter, Helfer/NU (Rechnungsprüfung) | `PC-63`, `PC-22`, `PC-81` |
| Disposition | Personal, NU, Geräte auf Baustellen × Tage; Konflikte; Änderungen senden | `PC-70`, `PC-32` |
| Nachunternehmer | Firmen, Pflicht-Unterlagen, Personen, Stundensätze, App-Einladung, Ausweis/A1, Mindestlohn | `PC-80` |
| Leitung | Kennzahlen, Oberbauleitung festlegen, Vertretung Lohnbüro, Änderungsprotokoll | `PC-90` |

## Offene Punkte Backoffice

Abgeglichen mit TempoVibe; Antworten und Quellen in [tempovibe-check.md](../tempovibe-check.md). Offen bleibt:

1. **Zweiter Faktor:** TempoVibe „gibt es nicht“, Tempo-`CLAUDE.md` nennt TOTP/Passkey laut Schema.
2. **Vorschläge bestätigen:** Passwort 12 Zeichen, automatische Abmeldung 30 Min., Link „Passwort vergessen“ 30 Min.
3. **Wer entscheidet Urlaub:** Text in `PC-24` sagt noch „Bauleiter“; Code und `CLAUDE.md`: Oberbauleitung, dann GL. Text anpassen.
4. **Schreibrechte Baustellen:** jeder mit Menüzugang darf anlegen, zuordnen, archivieren – so gewollt?
5. **Rollen „Buchhaltung“ und „kaufm. Leitung“** werden genannt, gibt es aber nicht.
6. **Überschneidungen in der Kolonne** auch bei der Oberbauleitung (`PC-50`) anzeigen? Bisher nur beim Bauleiter auf dem Handy.
7. **Zuschläge kürzen** am PC fehlt (nur ok/streichen).
8. **NU-Person einladen:** Brief oder Code über den Polier (`PC-80`)?
9. **PDF-Ausgaben** (Stundenzettel, Stundennachweis für den Bauherrn) und **Excel-Export** sind in der Demo nicht gebaut.
10. **Betriebsurlaub:** Ankündigungsfrist „[FRIST]“ und Abzug vom Konto „rechtlich prüfen“.
11. **Format ZEITERF.DAT**, Nachtrag und Stunden über 9,99 mit der Lohnbuchhaltung bestätigen (`CLAUDE.md`).
12. **Polier/Bauleiter am PC und am Handy** zeigen dieselben Daten. Vorschlag: Handy zuerst (Kette), PC-Seiten als Tabellen auf
    derselben API danach.
