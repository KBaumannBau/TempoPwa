# 4 Bauleiter (Handy)

PDF-Abschnitt „Handy: Bauleiter“ (Nr. 52–65), abgeglichen mit TempoVibe 4e7da8a (`screens/bau/Bauleitung.tsx`). Der Bauleiter ist die zweite Freigabestufe, zeichnet Helfer- und
NU-Stunden gegen und sieht Anträge seiner Leute zur Info. Disposition und Auswertungen gibt es nur am PC
(Hinweis in `B-14`). Dieselben Funktionen am PC: `PC-40`–`PC-44`.

Der Bauleiter ist angestellt, stempelt ohne Standort; Mehrstunden laufen auf sein Mehrstundenkonto. Seinen
eigenen Tag sendet er an die Oberbauleitung.

## Navigation

```mermaid
flowchart TD
  subgraph Tabs
    T1[Heute<br/>B-01]
    T2[Freigabe<br/>B-02, Zähler]
    T3[Urlaub<br/>B-07]
    T4[Baustellen<br/>B-10]
    T5[Mehr<br/>B-14]
  end
  T1 -->|x Tage freigeben| T2
  T1 -->|Helfer- und NU-Einträge| B05[B-05 Gegenzeichnen]
  T1 -->|Anträge zur Info| T3
  T1 -->|Eigenen Tag senden / Meine Zeit| B09[B-09 Meine Zeit]
  T2 --> B03[B-03 Tag ansehen] --> B04[B-04 Zurück an den Polier]
  T3 --> B08[B-08 Antrag ansehen]
  T4 --> B11[B-11 Baustelle] --> B12[B-12 Kosten]
  B11 --> B13[B-13 Nachtrag anlegen]
  T5 --> B09
  T5 --> B05
  T5 --> PC[PC-Ansicht → PC-40]
  B06[B-06 Stempeln vergessen] -.Einstieg aus Heute.-> T1
```

## `B-01` Heute (PDF 52) – [Kern]

Zu-tun-Liste (je Eintrag mit Unterzeile):

| Eintrag | Ziel |
|---|---|
| 5 Tage freigeben – vom Polier freigegeben | `B-02` |
| 3 Helfer- und NU-Einträge gegenzeichnen – Baustelle | `B-05` |
| 4 Anträge deiner Leute (zur Info) – entscheidet die Oberbauleitung: Namen | `B-07` |
| Eigenen Tag 10.11. senden – an die Oberbauleitung | `B-09` |
| (wenn vorhanden) Meldungen „Stempeln vergessen“ | `B-06` |

[Meine Zeit] → `B-09`.

## Freigabe

### `B-02` Freigabe (PDF 53) – [Kern]

- Baustellen-Wähler („1 von 5“), zuständiger Polier, Summe („1 Tag · zusammen 8,5 h“).
- Gruppen „Mit Hinweis“ / „Ohne Hinweis“: Name, Tag, Stunden, Herkunft (z. B. „Polier –“ = Tag eines Poliers).
- [Alle n freigeben] (nur ohne Hinweis); „Einzelne Tage mit Fragen erst öffnen und an den Polier zurückgeben.“
- Jede Zeile → `B-03`.

Was hier landet: vom Polier freigegebene Tage, Tage der Poliere selbst, vom Polier erfasste/nachgetragene Tage
(`P-07`/`P-09`).

### `B-03` Tag ansehen (PDF 54) – [Kern]

- Datum, Baustelle, Name.
- Hinweise (z. B. „Über 9 h mit nur 30 Min. Pause“, „Pause begründet: …“).
- Stempelungen, „Gearbeitet 9,5 h · Pause 30 Min.“
- [Zurück an Polier] → `B-04` / [Freigeben].
- Der Bauleiter korrigiert nicht und entscheidet keine Zuschläge (so auch im Code). [Zurück an Polier] gibt es nur bei Tagen,
  die ein Polier freigegeben hat; den Tag eines Poliers kann er nur freigeben.
- Freigabe gesperrt, solange ein Widerspruch offen ist (entscheiden in `PC-43`).
- Bei Baustellenwechsel geht der Tag erst weiter, wenn alle zuständigen Bauleiter freigegeben haben.

### `B-04` Zurück an den Polier (PDF 55) – [Kern]

- „Was soll der Polier klären? (Pflicht)“: Chips „Zuschlag bitte prüfen“, „Zeiten passen nicht zum Bautagebuch“, „Pause bitte klären“ + Freitext.
- [Zurückschicken] → Tag erscheint wieder in `P-02` unter „Bitte ansehen“.

### `B-05` Helfer und NU gegenzeichnen (PDF 56) – [Kern]

- Baustelle; Liste mit Checkbox: Name, Art („Eigener Helfer (Fa. Baumann)“ oder NU-Firma), Tag, von–bis, Stunden, Warnung („A1-Bescheinigung abgelaufen“).
- [n gegenzeichnen].
- Danach: eigene Helfer → Lohnbuchhaltung (`PC-10`), NU → Rechnungsprüfung (`PC-81`).
- Kein Ablehnen: Einzelne Einträge lassen sich abwählen, sie bleiben offen (Klärung mit dem Polier).

### `B-06` Stempeln vergessen (PDF 57) – [Kern], [Doppelt] mit `P-05`

„Hier landen die Meldungen der Poliere selbst und von Baustellen ohne Polier (z. B. Lager).“ Gleicher Baustein wie `P-05`;
im PDF leer („Keine offenen Meldungen.“).

## Anträge (nur Info)

### `B-07` Urlaub und Anträge (PDF 58) – [Kern]

- Hinweis: „Anträge entscheidet die Oberbauleitung. Du siehst die Anträge deiner Leute zur Info.“
- „Noch nicht entschieden (n)“: Name, Art, Zeitraum, Tage/Stunden, Stand („bei der Oberbauleitung“, „Oberbauleitung ok, liegt bei der Geschäftsleitung“).
- „Schon entschieden“: mit Status „genehmigt“.
- „Krankmeldungen gehen direkt an die Lohnbuchhaltung. Du siehst nur, wer bis wann fehlt.“
- Zeile → `B-08`.

### `B-08` Antrag ansehen (PDF 59) – [Kern]

- Art, gestellt am, Name; Zeitraum groß; Arbeitstage, Resturlaub danach, Baustelle.
- Warnung „Gleichzeitig frei in der Kolonne: …“ (Überschneidungen).
- Status.
- „Entscheiden muss die Oberbauleitung. Passt der Zeitraum nicht zur Baustelle, sag ihr Bescheid.“ – keine Aktion in der App.

## Eigene Zeit

### `B-09` Meine Zeit (PDF 60) – [Kern]

- Karte Heute: Stunden, „Noch nicht gestempelt“, [Arbeitsbeginn] (Stempeln wie `MA-01`, ohne Standort).
- Karte Vortag: Zeiten, Pause, Stunden, [An die Oberbauleitung senden].
- „Als Angestellter stempelst du ohne Standort. Mehrstunden laufen auf dein Mehrstundenkonto.“
- Mehrstundenkonto: „Mehr → Mein Mehrstundenkonto“ öffnet `MA-11` (für Angestellte das Mehrstundenkonto; Buchungen wie `PC-21`).

## Baustellen – [Später]

### `B-10` Baustellen (PDF 61)

Liste der eigenen Baustellen: Kostenstelle, Adresse, Ort, Polier → `B-11`.

### `B-11` Baustelle (PDF 62)

- Stunden Ist von Soll mit Ampel (wie `P-13`).
- Kosten „366.900 € von 368.000 €“ → `B-12`.
- Nachträge: Nr., Bezeichnung, Datum, Status (beauftragt/angeboten), Stunden, Betrag; „Beauftragt zusammen“.
- [Nachtrag anlegen] → `B-13`.

### `B-12` Kosten (PDF 63) – [Doppelt] mit `P-14`

Wie `P-14`.

### `B-13` Nachtrag anlegen (PDF 64)

- Formular: Bezeichnung, Lohn €, Material €, Geräte €, Nachunternehmer €, Stunden, Status (angeboten/beauftragt/abgelehnt), Summe.
- Nummer automatisch (NT 04). [Speichern].
- Nur „beauftragt“ zählt zum Soll (`PC-62`).

## `B-14` Mehr (PDF 65) – [Kern]

| Gruppe | Eintrag | Ziel |
|---|---|---|
| Für mich | Meine Zeit · Mein Mehrstundenkonto · Meine Anträge | `B-09`, `MA-11`, `MA-12` |
| Baustellen | Helfer und NU gegenzeichnen | `B-05` |
| Am PC | PC-Ansicht öffnen (Disposition, Auswertungen) | `PC-40` |
| Hilfe | Hilfe · Häufige Fragen · Einführung · Datenschutz | `Z-07`, `Z-08`, `Z-04`, `Z-03` |
| Sicherheit | Mitteilungen · Passwort ändern · Meine Geräte | `MA-19`, `MA-22`, `MA-21` |
| – | [Auf diesem Handy abmelden] | `Z-01` |
| Hinweis | „Disposition und Auswertungen gibt es nur am PC.“ | – |
| Nur in der Demo | Andere Person wählen | [Demo] |
