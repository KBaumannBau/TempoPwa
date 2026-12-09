# 7 Geschäftsleitung

Die Geschäftsleitung sieht alle Seiten der Verwaltung (Menü wie Lohn plus eigene Übersicht). Eigener Bildschirm: `PC-90`.

## `PC-90` Übersicht Geschäftsleitung (PDF 81)

Startseite der Geschäftsleitung; Menüeintrag mit Zähler (offene Urlaubsanträge). „Stand … · Monat läuft noch“.

### 1. Zu erledigen: Urlaubsanträge zur Genehmigung – [Kern]

- „Zweite Stufe: Die Oberbauleitung hat schon genehmigt und weitergegeben. Weg: Mitarbeiter → Oberbauleitung → Geschäftsleitung.
  Erst mit der Entscheidung hier ist der Urlaub genehmigt. Anträge der Oberbauleitung selbst kommen direkt hierher.“
- Zähler: offen · genehmigt · abgelehnt.
- Tabelle: Mitarbeiter (Gruppe, Baustelle), Zeitraum (Art), Tage, Rest danach, Entscheidung [Ablehnen] / [Genehmigen] bzw. Chip.
  Ablehnen: „Grund der Ablehnung (Pflicht)“, geht an den Mitarbeiter und die Oberbauleitung. Genehmigen: „Geht an die Verwaltung.“
- „Noch bei der Oberbauleitung (kommen erst nach ihrer Entscheidung hierher): …“
- Hinweis „Mehrstunden über 100 h: … Weitere Überstunden nur mit Genehmigung der Geschäftsleitung.“ → `PC-21`.

### 2. Kennzahlen – [Später]

Stunden Vormonat übernommen (n von m) · Heute abwesend (krank, Urlaub) · Konten über 150 h · Nachunternehmer mit Warnung (Namen) ·
Betriebsurlaub (offen / festgelegt, Zeitraum). Jede Kachel ist ein Link: `PC-10`, `PC-24`, `PC-22`, `PC-80`, `PC-25`.

### 3. Baustellen: Soll-Ist und Tendenz – [Später]

Wie die Tabelle in `PC-50` (Baustelle, Bauleiter, Polier, Ist, Soll, Verbrauch, disponiert, Vorschau) mit Links
[Kosten je Baustelle ›] → `PC-62`, [Auswertung je Baustelle ›] → `PC-63`.
„Lohnstunden seit Baubeginn, ohne Angestellte (umgelegt). Disponiert = laut Einteilung der nächsten 10 Tage geplant. Die Ampel richtet sich nur nach dem Ist.“

### 4. Oberbauleitung festlegen – [Kern]

„Die Oberbauleitung entscheidet alle Anträge (Urlaub, Frei vom Konto, Arbeitsbefreiung). Der eingeteilte Bauleiter sieht sie nur. Urlaub
kommt danach zur Geschäftsleitung. Außerdem gibt die Oberbauleitung die eigenen Tage der Bauleiter frei.“
Auswahl Oberbauleiter (angestellte Bauleiter), [Festlegen], „Jetzt: …“ → bestimmt, wer `PC-50` bekommt. Die bisherige Oberbauleitung
wird danach als Bauleiter geführt (Hinweis vor dem Festlegen).

### 5. Vertretung des Lohnbüros durch die Buchhaltung – [Später]

„Schaltet die Geschäftsleitung ein und aus (mit Zeitraum). In der Zeit sieht die Buchhaltung die Seiten von Personal / HR / Lohn.“
Von, Bis, [Vertretung einschalten]. Anzeige auch in `PC-03`. Tabelle `vertretung`.
Die Rolle „Buchhaltung“ gibt es weder im PDF noch im TempoVibe-Code (Rollenliste ohne Buchhaltung) **[Klären]**.

### 6. Änderungsprotokoll (inhaltlich) – [Kern]

„Wer hat Stunden, Urlaub oder Stammdaten geändert. Sehen Geschäftsleitung, kaufm. Leitung und Personal / HR / Lohn. Zu den
Stundensätzen der Nachunternehmer gibt es kein Protokoll.“ Tabelle: Zeit, Wer, Was, Begründung. Quelle `protokoll.eintrag`.
Rolle „kaufm. Leitung“ taucht nur hier auf, auch im Code nicht als Rolle **[Klären]**.

Abgrenzung: Das **technische** Protokoll (Anmeldungen, Rechte) sieht der Administrator in `PC-03`; das **inhaltliche** hier.
