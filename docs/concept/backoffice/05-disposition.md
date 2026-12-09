# 5 Disposition

„Mitarbeiter, Nachunternehmer und Geräte auf Baustellen einteilen · bedienen: Oberbauleitung und Bauleitung“.
Alle anderen Rollen mit Menüzugang (Lohn, Einkauf, GL) sehen die Seite „nur lesen“ (TempoVibe `PcDisposition`).
Die Disposition speist die Einteilung auf dem Handy (`MA-09`, `MA-10`, `NU-01`, `P-12`), die Vorauswahl bei Helfer/NU
(`P-10`) und die Tendenz in den Auswertungen (`PC-63`).

## `PC-70` Disposition (PDF 76) – [Kern]

### Kopf

- Woche: [‹] „KW 46 · 09.11.–13.11.2026“ [›] · [Heute] · [Änderungen senden] (aktiv, sobald etwas geändert ist).
- **Nachricht vom Polier** (blaue Leiste): Absender (Rolle, Baustelle), Zeit, Text; [✓ Erledigt]. Quellen: `PC-32` (Polier am PC)
  und `NU-01` („Falsche Baustelle melden“).

### Steuerung

| Gruppe | Optionen |
|---|---|
| Was | Personal (n) · Nachunternehmer (n) · Geräte (n) |
| Zeitraum | Tag · Woche · 2 Wochen · Monat |
| Ansicht | Baustellen × Tage · Personen × Tage · Baustellen × Personen (ein Tag); [⇄ Achsen tauschen]; Anzeige „Zeilen: … · Spalten: …“ |
| Filter | Polier (alle / einzeln) · Qualifikation · ☐ nur Freie · ☐ auch Baustellen ohne Einteilung |

### Konflikte

Rote Leiste „▶ n Konflikte im Zeitraum (abwesend, aber eingeteilt oder NU-Unterlagen ungültig)“, aufklappbar.

### Palette „Wer ist frei?“ (links)

- Tag wählen (Mo–Fr).
- Bedienung: „Ziehen und in der Tabelle ablegen, oder anklicken und dann auf ‚+ hier‘ klicken. Auf den Namen der Baustelle ablegen =
  an allen Tagen im Zeitraum. Eine eingeteilte Pille lässt sich verschieben; mit gedrückter Strg-Taste wird sie kopiert.“
- Gruppen: Ganze Kolonne (z. B. „Kolonne … · 11 Personen“) · Poliere und Vorarbeiter · Facharbeiter · Helfer · Azubis;
  je Person Pille mit aktueller Baustelle oder Status („krank“).

### Tabelle (Ansicht Baustellen × Tage)

- Zeile je Baustelle: Kostenstelle, Adresse, Maßnahme, „Bauleiter: … · Melden bei: …“, [Mo-Besetzung auf alle Tage].
- Zelle je Tag: Pillen (Name, [½] halbtags, [×] entfernen).
- Fußzeile „Summe“: je Tag „n eingeteilt · n frei“.

### Legende (Pillen-Arten)

| Pille | Bedeutung |
|---|---|
| ★ Name | Ansprechpartner („Melden bei“) |
| Name (blau) | eigener Mitarbeiter |
| Name (lila) | Nachunternehmer |
| ! Name (rot) | NU mit ungültigen Unterlagen oder fehlender Mindestlohn-Unterschrift |
| ~~Name~~ (rot umrandet) | eingeteilt, aber abwesend |
| Gerät ↦ | Gerät muss am nächsten Arbeitstag umgesetzt werden |
| Name (orange umrandet) | geändert, noch nicht gesendet |
| Name · VM | nur vormittags |

Summen: Personentage je Baustelle, eingeteilte und freie Mitarbeiter je Tag, Auslastung je Person.
Abwesenheiten kommen automatisch aus der App oder aus `PC-24`.
[Änderungen senden]: Betroffene mit App bekommen eine Mitteilung; ohne Smartphone informiert der Polier.

### Was im PDF nicht zu sehen ist

Reiter Nachunternehmer und Geräte, Ansichten Personen × Tage und Baustellen × Personen, Inhalt der Konfliktliste.
Diese Teile aus TempoVibe übernehmen. Die Disposition ist der aufwendigste Bildschirm des Backoffice (Drag & Drop,
Mehrfachansichten); Vorschlag: zuerst „Baustellen × Tage, Personal, Woche“ bauen, Rest danach.

## `PC-32` Einteilung Polier (PDF 86) – [Kern]

„nur lesen, die Disposition macht Bauleitung bzw. Oberbauleitung“.

- Je eigene Baustelle Tabelle: Tag · Personen (Pillen, „! Name“ bei NU-Warnung) · Geräte.
- **Nachricht an die Verwaltung:** „Zum Beispiel: Gerät nicht mehr nötig, ein Mann mehr ab Donnerstag. Die Nachricht erscheint oben
  in der Disposition.“ Felder Baustelle (allgemein / Baustelle), Nachricht, [Senden]; darunter gesendete Nachrichten mit Status („offen“).
- Auf dem Handy gibt es dafür keinen eigenen Bildschirm; der Polier sieht die Einteilung dort über `P-12 Kolonne` bzw. `MA-09`.
  Eine Nachricht vom Handy des Poliers gibt es in TempoVibe nicht (auch nicht unter Hilfe, anders als in `porting-status.md`) **[Klären]**, ob nötig.
