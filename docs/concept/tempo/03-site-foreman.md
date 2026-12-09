# 3 Polier (Handy)

PDF-Abschnitt „Handy: Polier“ (Nr. 37–51), abgeglichen mit TempoVibe 4e7da8a (`screens/polier/*`). Der Polier prüft und gibt die Tage seiner Kolonne frei, erfasst
Zeiten für Leute ohne App und schreibt Helfer- und NU-Stunden. Oberfläche nur Deutsch. Dieselben Funktionen gibt
es am PC (`PC-30`–`PC-33`).

Der Polier ist angestellt und wird nicht geortet. Seinen eigenen Tag gibt die Bauleitung frei.

## Navigation

```mermaid
flowchart TD
  subgraph Tabs
    T1[Heute<br/>P-01]
    T2[Freigabe<br/>P-02, Zähler]
    T3[Kolonne<br/>P-12]
    T4[Baustelle<br/>P-13]
    T5[Mehr<br/>P-15]
  end
  T1 -->|Zum Stempeln| MA01[MA-01 Heute Mitarbeiter-Ansicht]
  T1 -->|x Tage freigeben| T2
  T1 -->|Meldung Stempeln vergessen| P05[P-05 Vorschläge]
  T1 -->|Stunden für … erfassen| P07[P-07 Stunden ohne Handy] --> P08[P-08 PIN]
  T1 -->|Helfer und NU eintragen| P10[P-10 Helfer und NU]
  T2 --> P03[P-03 Tag ansehen] --> P04[P-04 Zeit korrigieren]
  T2 --> P06[P-06 Schon freigegeben]
  T4 --> P14[P-14 Kosten]
  T5 --> P07
  T5 --> P09[P-09 Zeiten nachtragen]
  T5 --> P10
  T5 --> P11[P-11 Ausfall melden]
  T5 --> P05
  T5 --> FM[Für mich: MA-01, MA-09, MA-11, MA-12]
  T5 --> MA23[MA-23 Ausweis eintragen]
  T5 --> PC[PC-Ansicht öffnen → PC-30]
```

## `P-01` Heute (PDF 37) – [Kern]

| Element | Inhalt | Ziel |
|---|---|---|
| Kopf | Datum, Gruß | – |
| Karte „Meine Zeit heute“ | „Noch nicht gestempelt“ | [Zum Stempeln] → `MA-01` (eigene Zeit, ohne Ortung) |
| „Zu tun“ | 9 Tage freigeben (je Baustelle: 25050: 7 · 25062: 2) | → `P-02` |
| | 1 Meldung „Stempeln vergessen“ (Name) | → `P-05` |
| | Stunden für … erfassen (ohne Handy, bestätigt mit PIN) | → `P-07` |
| | Helfer und Nachunternehmer eintragen (Stunden laut Disposition) | → `P-10` |

Die Zu-tun-Liste ist dieselbe wie in `PC-30` (Übersicht am PC).

## Freigabe

### `P-02` Freigabe (PDF 38) – [Kern]

- Baustellen-Wähler („Baustelle · 1 von 3“) – nur eigene Baustellen.
- Summe: „7 Tage · zusammen 58,4 h“.
- Gruppe **„Bitte ansehen (n)“**: Tage mit Hinweis (z. B. „Wartet auf Antwort … zur Korrektur (+1)“, „Ende: Standort ca. 400 m entfernt“, Zuschläge).
- Gruppe **„Ohne Auffälligkeit (n)“**: Name, Tag, Zeiten, Stunden.
- [n Tage freigeben] = Sammelfreigabe der Tage ohne Auffälligkeit.
- Link [Schon freigegeben] → `P-06`.
- Jede Zeile → `P-03`.

Regeln (Server, so im TempoVibe-Store): nie den eigenen Tag; nicht, solange eine Korrektur unbeantwortet ist (außer „ohne
Rückmeldung entschieden“); bei Baustellenwechsel geht der Tag erst weiter, wenn **alle** zuständigen Poliere freigegeben haben;
beim Freigeben werden offene Zuschläge als bestätigt gesetzt; Tage, die er selbst erfasst/nachgetragen hat, gibt der Bauleiter frei.

### `P-03` Tag eines Mitarbeiters (PDF 39) – [Kern]

- Datum, Name; Hinweis oben (z. B. „Ende: Standort ca. 400 m entfernt“).
- Stempelungen: Uhrzeit + Art (Beginn, Pause, Weiter, Ende), Abweichung „ca. 400 m weg“.
- Begründung des Mitarbeiters zur Abweichung.
- Kennzahlen: Arbeit · Pause · Wegezeit (Wegezeit nur Anzeige, Lohnbuchhaltung rechnet).
- [Zeit korrigieren] → `P-04`.
- Zuschläge je Art mit Stunden und Beschreibung (z. B. „Staub und Atemschutz · 2,5 h · Halbmaske mit Wechselfilter“),
  „Wann gibt es das? (§ 6 BRTV)“, Entscheidung **[Bestätigen] [Kürzen] [Streichen]**.
- Bei zu wenig Pause: „Pause zu kurz: Begründung (Pflicht)“ mit Chips + Freitext; die Begründung sieht der Bauleiter (`B-03`).
- [Tag freigeben] (gesperrt, solange eine Korrektur auf Antwort wartet).

### `P-04` Zeit korrigieren (PDF 40) – [Kern]

- „Welche Zeit?“: Auswahl einer Stempelung (Beginn, Pause, Weiter, Ende).
- Richtige Uhrzeit.
- Grund (Pflicht): Chips „Mit Mitarbeiter besprochen“, „Falsch gestempelt“, „Laut Bautagebuch“ + Freitext.
- „Die alte Zeit bleibt gespeichert. Der Mitarbeiter sieht die Änderung und kann widersprechen. Freigeben kannst du erst nach der Antwort.“
- [Korrektur speichern] → zurück zu `P-03`; Mitarbeiter bekommt `MA-08`.
- Nur vorhandene Stempelungen werden geändert (alter Eintrag bleibt, neuer ersetzt ihn). Fehlende Zeiten kommen über `P-05`
  (Meldung des Mitarbeiters) oder `P-09` (nachtragen), nicht über diese Seite.

### `P-05` Stempeln vergessen – Vorschläge (PDF 41) – [Kern]

- Je Meldung: Name, Tag, gemeldet am, „Gestempelt: …“, „Vorschlag: Ende 16:15“.
- [Ablehnen] / [Übernehmen].
- „Übernommene Zeiten sind als Korrektur gekennzeichnet. Ist der Tag noch nicht gesendet, prüft und sendet ihn der Mitarbeiter selbst.“
- Übernehmen erzeugt die Stempelung(en) als Korrektur (Pause = Pause + Weiter). Tag noch offen → Mitarbeiter bekommt
  „Prüfe den Tag und sende ihn“; Tag schon weitergegeben → zurück zum Polier, alle Freigaben neu, ggf. Hinweis an die Lohnbuchhaltung.
- Die eigene Meldung bearbeitet nie man selbst.
- Gleicher Baustein bei `B-06` (für Meldungen der Poliere und Baustellen ohne Polier).

### `P-06` Schon freigegeben (PDF 42) – [Kern]

Die letzten 30 Tage, die dieser Polier freigegeben hat: Name, Datum, Stunden, Stand (beim anderen Polier · bei Bauleitung ·
an Lohnbuchhaltung). Nur lesen.

## Stunden für andere

### `P-07` Stunden ohne Handy (PDF 43) – [Kern]

- Person (Mitarbeiter mit Merkmal „ohne App“), Tag (Heute / Vortag), Baustelle.
- Beginn, Ende, Pause (0/30/45/60 Min.), berechnete Arbeitszeit.
- [Weiter: … bestätigt] → `P-08`.

### `P-08` PIN-Bestätigung (PDF 44) – [Kern]

- Zusammenfassung (Name, Tag, Zeiten, Pause, Stunden).
- „…, stimmen die Zeiten? Dann gib deine PIN ein.“ – der Mitarbeiter tippt auf dem Handy des Poliers.
- Ziffernblock; [Abbrechen, später bestätigen].
- Falsche PIN: „Die PIN stimmt nicht.“ Richtige PIN: „… hat bestätigt. Der Tag liegt jetzt bei der Bauleitung.“
  Die Polier-Stufe gilt damit als erledigt (wer erfasst, gibt nicht frei).
- PIN nur als Hash. Fehlversuche sind in der Demo unbegrenzt – Vorschlag 5 Versuche, dann 15 Min. **[Klären]**.

### `P-09` Zeiten nachtragen (PDF 45) – [Kern]

- „Zum Beispiel, wenn ein Handy verloren ging. Der Mitarbeiter sieht den Eintrag später in seiner App.“
- Für wen (Auswahl mit Zustand, z. B. „Handy abgemeldet“), Tag (letzte 5 Arbeitstage), Beginn, Ende, Pause.
- Grund (Pflicht, z. B. „Handy verloren“).
- [Nachtragen] → Mitteilung an den Mitarbeiter; er prüft und sendet den Tag in `MA-06` (oder bestätigt mit PIN auf dem Handy des
  Poliers). Der nachtragende Polier gilt als freigegeben, der Tag geht an den Bauleiter.

### `P-10` Helfer und Nachunternehmer (PDF 46) – [Kern]

- Baustelle, Tag (Heute / Vortag).
- „Eigene Helfer (Fa. Baumann)“ – Mitarbeiter ohne App: Checkbox, Name, Tätigkeit.
- „Nachunternehmer · Lohnleister laut Disposition“: Checkbox, Name, Firma, Tätigkeit.
- Warnungen je Person (z. B. „A1-Bescheinigung abgelaufen. Bitte mit der Bauleitung klären, bevor er arbeitet.“).
- Gewählt: je Person Beginn, Ende, Pause (0/30/45/60), Stunden berechnet; Vorbelegung 07:00–16:00, 60 Min. bzw. die schon
  gespeicherten Werte. Erneutes Speichern setzt „gegengezeichnet“ zurück.
- [Stunden speichern] → `B-05` Gegenzeichnen.

## Baustelle und Kolonne

### `P-11` Ausfall melden (PDF 47) – [Später]

Außerhalb 01.12.–31.03. nur der Hinweis „Erst ab 01.12. …“ (+ „Demo: trotzdem ansehen“ [Demo]). Im Winter (TempoVibe `PAusfall`):

- Baustelle (eigene), Art: Schlechtwetter / Anderer Ausfall, „Ab wann?“ (Uhrzeit).
- „Wer ist betroffen? (n)“: heute eingeteilte, nicht abwesende Personen, alle vorausgewählt, einzeln abwählbar.
- [Ausfall melden] → „Ausfall gemeldet … Die Lohnbuchhaltung bekommt die Meldung.“; „Gemeldet von …“.
- Tabellen `ausfall`, `ausfall_person`.

### `P-12` Kolonne (PDF 48) – [Kern]

- Baustelle, Tag (Mo–Fr der Woche), Adresse, Anzahl eingeteilt.
- Liste: Name, Funktion, Status („noch nicht da“, „abwesend bis 12.11.“, vermutlich „da seit …“).
- „Gründe für Abwesenheit sieht nur die Lohnbuchhaltung.“

### `P-13` Baustelle (PDF 49) – [Später]

- Baustellen-Wähler; Stunden Ist von Soll mit Balken und Ampel („Soll bis heute … · drüber (+1649 h)“).
- „Diese Woche (gesendete Tage)“ je Tag.
- [Kosten der Baustelle] → `P-14`.

### `P-14` Kosten (PDF 50) – [Später], [Doppelt] mit `B-12`

Lohn, Material, Geräte mit Ist und Soll und Ampelpunkt; „Gesamt mit Nachunternehmern“. „Stand aus der
Baustellenabrechnung. Nachunternehmer stecken nur in der Gesamtsumme.“ Keine Löhne einzelner Kollegen.

## `P-15` Mehr (PDF 51) – [Kern]

| Gruppe | Eintrag | Ziel |
|---|---|---|
| Kolonne | Stunden ohne Handy · Zeiten nachtragen · Helfer und Nachunternehmer · Ausfall melden (01.12.–31.03.) · Stempeln vergessen | `P-07`, `P-09`, `P-10`, `P-11`, `P-05` |
| Für mich | Meine Zeit stempeln · Meine Einteilung · Mein Konto · Urlaub und Anträge | `MA-01`, `MA-09`, `MA-11`, `MA-12` |
| Nachunternehmer | Ausweis eintragen | `MA-23` |
| Am PC | PC-Ansicht öffnen | `PC-30` |
| Hilfe | Hilfe · Häufige Fragen · Einführung · Datenschutz | `Z-07`, `Z-08`, `Z-04`, `Z-03` |
| Sicherheit | Mitteilungen · Passwort ändern · Meine Geräte | `MA-19`, `MA-22`, `MA-21` |
| – | [Auf diesem Handy abmelden] | `Z-01` |
| Nur in der Demo | Andere Person wählen | [Demo] |

Hinweis: „Mitteilungen“ steht unter „Sicherheit“ – besser unter „Für mich“.
