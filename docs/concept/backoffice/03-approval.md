# 3 Freigabe am PC (Polier, Bauleiter, Oberbauleitung)

Dieselbe Freigabekette wie auf dem Handy ([Tempo 3](../tempo/03-site-foreman.md), [Tempo 4](../tempo/04-site-manager.md)),
am PC als Tabellen für viele Tage auf einmal. Gleiche API-Operationen, gleiche Regeln (Server). Abgeglichen mit TempoVibe
4e7da8a (`screens/pc/Leitung.tsx`, Aktionen in `domain/store.tsx`).

```
Mitarbeiter sendet → Polier (PC-31) → Bauleiter (PC-41) → Personal / HR / Lohn (PC-10)
Polier-Tag ───────────────────────→ Bauleiter (PC-41)
Bauleiter-Tag ────────────────────→ Oberbauleitung (PC-50)
Helfer/NU (Polier PC-33) ─────────→ Bauleiter gegenzeichnen (PC-42)
Widerspruch gegen Korrektur ──────→ Bauleiter (PC-43)
```

Was am PC **nicht** geht (Hinweis in `PC-31`): Zeiten ohne Handy erfassen, Vorschläge „Stempeln vergessen“ und PIN-Bestätigung
laufen über das Handy des Poliers (Links „Stunden ohne Handy“, „Vorschläge“).

## Polier

Seitenleiste: Übersicht · Freigabe (Zähler) · Einteilung · Helfer und NU · Auswertung je Baustelle; unten [Auf dem Handy ansehen].

### `PC-30` Übersicht Polier (PDF 84) – [Kern]

- Kacheln: Zu prüfen (Tage bei dir) · Kolonne heute (Personen auf n Baustellen) · Offene Rückfragen (Widersprüche, entscheidet der Bauleiter).
- „Heute zu tun“: n Tage zur Freigabe · Meldungen „Stempeln vergessen“ · Stunden ohne Handy erfassen · Helfer- und NU-Stunden schreiben;
  je Status-Chip „offen“ und [öffnen ›] (→ `PC-31`, `PC-33` bzw. Handy).
- „Meine Baustellen“: Baustelle, Bauleiter, Polier, Ist, Soll, Verbrauch (Ampel), disponiert, Vorschau.
- Fußtext: nur eigene Baustellen und Kolonne; keine Löhne einzelner Kollegen, keine Standortdaten; Angestellte zählen nicht in die Baustellensumme.

### `PC-31` Freigabe Polier (PDF 85) – [Kern]

- Brotkrumen zeigt die Kette: „Mitarbeiter → Polier (du) → Bauleiter → Verwaltung“.
- [Alle ohne Hinweis freigeben (n)]; „Tage mit Hinweis gibst du einzeln frei.“
- Je Baustelle eine Tabelle: Mitarbeiter (Name, Funktion) · Tag und Zeiten (Pause) · Stunden · Zuschläge (je Zuschlag
  Stunden mit [ok] / [streichen]) · Status und Hinweis (Chips, z. B. „Wartet auf Antwort … zur Korrektur“,
  „Korrigiert: Pause 12:00–12:30 ergänzt“, „Ende: Standort ca. 400 m entfernt“, „kein Hinweis“) ·
  Aktion: [Freigeben] (gesperrt bei offener Korrektur) · [Korrigieren] · [Ohne Rückmeldung entscheiden].
- Unterschied zum Handy: Zuschläge nur ok/streichen, „Kürzen“ nur auf dem Handy (Vorschlag: am PC ergänzen) **[Klären]**.
- [Ohne Rückmeldung entscheiden]: markiert unbeantwortete Korrekturen als „ohne Rückmeldung“, danach ist [Freigeben] möglich.

### `PC-33` Helfer und Nachunternehmer (PDF 87) – [Kern]

- Info: Für Personen ohne App schreibt der Polier die Stunden, der Bauleiter zeichnet gegen; eigene Helfer → Lohnbuchhaltung,
  NU → Rechnungsprüfung. [Stunden heute schreiben ›] → Handy-Formular `P-10` (am PC nur Übersicht).
- Tabelle: Datum, Baustelle, Name (+ Warnung „A1-Bescheinigung abgelaufen“), Firma (eigen/NU), von–bis, Stunden, Gegengezeichnet („beim Bauleiter“).

`PC-32` Einteilung (Polier): siehe [5 Disposition](05-disposition.md).

## Bauleiter

Seitenleiste: Übersicht · Freigabe · Gegenzeichnen · Widersprüche · Urlaub und Anträge (je mit Zähler) · Projektkosten · Disposition · Auswertung je Baustelle.

### `PC-40` Übersicht Bauleiter (PDF 88) – [Kern]

- „Heute zu tun“ (je Zahl, Chip offen/erledigt, [Bereich öffnen ›]): Tage freigeben (vom Polier geprüft) → `PC-41` ·
  Helfer-Stunden gegenzeichnen (Vier-Augen) → `PC-42` · Meldungen „Stempeln vergessen“ der Poliere (auf dem Handy) → `B-06` ·
  Widersprüche entscheiden → `PC-43` · Anträge deiner Leute (zur Info) → `PC-44`.
- „Meine Baustellen“: wie `PC-30`, alle Baustellen des Bauleiters.
- „So läuft die Freigabe“: 1 Mitarbeiter sendet → 2 Polier gibt frei (bei Wechsel jeder für seine Baustelle) → 3 Bauleiter
  (du) → 4 Personal/HR/Lohn übernimmt. „Wer erfasst, gibt nicht frei: Tage, die der Polier für Leute ohne Handy erfasst oder
  nachgetragen hat, und die eigenen Tage der Poliere gibst du frei.“
- „Mein eigener Tag“: Stand, [Tag an die Oberbauleitung senden], [Auf dem Handy stempeln ›].

### `PC-41` Freigabe Bauleiter (PDF 89) – [Kern]

- „Die Poliere haben diese Tage geprüft. Nach deiner Freigabe übernimmt Personal / HR / Lohn.“
- [Alle ohne Hinweis freigeben (n)]; „Tage mit Hinweis und vom Polier erfasste Tage gibst du einzeln frei.“
- Je Baustelle Tabelle: Mitarbeiter (Funktion, z. B. Polier) · Tag und Zeiten · Stunden · Zuschläge · Status und Hinweis
  („Über 9 h mit nur 30 Min. Pause“, „Pause begründet: …“) · Aktion [Freigeben] / [Zurück an Polier] (→ Grund wie `B-04`).

### `PC-42` Gegenzeichnen (PDF 90) – [Kern]

- „Der Polier oder Vorarbeiter hat die Stunden für Personen ohne App geschrieben. Du zeichnest gegen. Wer eine App hat, sendet selbst.“
- [Alle ohne Warnung gegenzeichnen].
- Tabelle: Person (+ Warnung), Baustelle · Tag, Firma (Marke „NU“), von–bis · Pause, Stunden, Tätigkeit, [Gegenzeichnen].

### `PC-43` Widersprüche (PDF 91) – [Kern]

- Tabelle: Mitarbeiter · Tag, Korrektur, Begründung Polier, Widerspruch, Entscheidung (im PDF leer: „Kein Widerspruch offen.“).
- „Nichts wird überschrieben: Gilt die ursprüngliche Zeit, entsteht eine neue Korrektur, die alte bleibt im Verlauf.“
- Entscheidung je Zeile: [Korrektur bleibt] / [Ursprüngliche Zeit gilt] (es entsteht eine neue Korrektur zurück auf die alte Zeit;
  ein schon übernommener Tag geht an die Lohnbuchhaltung zurück). Danach Chip mit der Entscheidung.
- Solange ein Widerspruch offen ist, kann der Bauleiter den Tag nicht freigeben; `PC-40` und Freigabe verlinken hierher.
- Nur am PC (auf dem Handy des Bauleiters gibt es keine Widerspruchsseite).

### `PC-44` Urlaub und Anträge (PDF 92) – [Kern]

„zur Info, es entscheidet die Oberbauleitung“. Tabelle: Mitarbeiter (Baustelle, Bauleiter), Art, Zeitraum, Tage, Status.
„Einwände klärst du direkt mit der Oberbauleitung.“ Keine Aktionen. Handy-Pendant `B-07`/`B-08` zeigt zusätzlich Überschneidungen in der Kolonne.

## Oberbauleitung

Seitenleiste: Tage der Bauleiter · Baustellen (Projektkosten, Baustellenarchiv) · Disposition · Nachunternehmer · Auswertung je Baustelle.

### `PC-50` Tage der Bauleiter (PDF 83) – [Kern]

Startseite der Oberbauleitung. Drei Teile:

1. **Freigabe der Tage von Bauleitern und Angestellten:** „Bauleiter geben ihre eigenen Stunden nicht selbst frei. Sie senden
   sie an die Oberbauleitung. Nach deiner Freigabe übernimmt Personal / HR / Lohn.“ [Alle ohne Hinweis freigeben (n)];
   im PDF leer („Zurzeit liegt kein Tag bei der Oberbauleitung.“). Tabelle vermutlich wie `PC-41`.
2. **Anträge entscheiden:** „Alle Anträge kommen zu dir. Der eingeteilte Bauleiter sieht sie nur. Urlaub geht nach deiner
   Genehmigung an die Geschäftsleitung. Frei vom Konto entscheidest du endgültig. Arbeitsbefreiung genehmigst du unter Vorbehalt,
   das Büro prüft den Nachweis. Deine eigenen Anträge entscheidet die Geschäftsleitung.“
   Tabelle: Mitarbeiter (Baustelle, Bauleiter), Art (Stunden bei Frei vom Konto), Zeitraum, Tage, Status, [Ablehnen] / [Genehmigen]
   (Arbeitsbefreiung: [Genehmigen (Vorbehalt)]). Ablehnen öffnet „Grund (Pflicht)“; der Mitarbeiter bekommt eine Mitteilung mit Grund.
   Eigene Anträge entscheidet niemand selbst.
3. **Alle Baustellen:** Baustelle, Bauleiter, Polier, Ist, Soll, Verbrauch (Ampel), disponiert, Vorschau.

Offen: Überschneidungen in der Kolonne (wie `B-08`) auch hier anzeigen **[Klären]**.
Der Name „Tage der Bauleiter“ trifft den Inhalt nur zu einem Drittel – besser „Übersicht Oberbauleitung“.
