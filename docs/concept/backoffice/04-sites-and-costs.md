# 4 Baustellen, Kosten, Auswertungen

Bedient von Oberbauleitung, Einkauf, Geschäftsleitung und Lohn (Rechte je Bereich siehe [README](README.md#rollen-und-menüs)).
Abgeglichen mit TempoVibe 4e7da8a (`screens/pc/Baustellen.tsx`, `Auswertung.tsx`). Kosten und Nachträge
hängen nicht an der Stunden-Kette: Marke **[Später]**, außer den Baustellen-Stammdaten, die jede Kette braucht.

```
Baustellen                 PC-60  (Stammdaten, Zuordnung) ─┬─ [Zum Archiv] → PC-61
├── Projektkosten          PC-62                            └─ [Stunden] → PC-63
└── Baustellenarchiv       PC-61
Auswertung je Baustelle    PC-63  ─→ Mitarbeiter-Link → PC-22
```

## `PC-60` Baustellen (PDF 73) – [Kern]

- Brotkrumen „Aktuelle Kostenstellen · Stand …“; [Zum Archiv] → `PC-61`; [Baustelle anlegen].
- Suche (Kostenstelle, Adresse, Maßnahme); Sortierung Kostenstelle / Adresse / Bauleiter.
- Tabelle: Kst. · Adresse · Baumaßnahme · **Bauleiter** (Auswahl) · **Polier** (Auswahl) · **Vorarbeiter** (Auswahl) ·
  Ortung (✓ / „ohne“) · Archiv ([Archivieren], gesperrt solange „n Tage offen“; Link [Stunden] → `PC-63`).
- Erklärung Ortung: ✓ = App ermittelt aus der Adresse die Koordinaten und prüft bei Start, Pause, Wechsel, Ende;
  „ohne“ = Kostenstelle ohne festen Ort (Regie, Kleinaufträge, Gewährleistung). Gespeichert wird nur das Ergebnis.
  Angestellte werden nicht geortet.
- Archiv: erst, wenn alle Tage freigegeben und übernommen sind.

Die Auswahl Bauleiter/Polier/Vorarbeiter erzeugt die Rollen je Baustelle (sichtbar in `PC-03` als „aus der Baustellenliste“).
**[Baustelle anlegen]** (Formular oberhalb der Tabelle, aus TempoVibe):
Kostenstelle (Pflicht, 3–5 Ziffern, eindeutig – auch gegen das Archiv) · Straße und Hausnummer · PLZ (5 Ziffern) · Ort · Bauleiter (Pflicht) ·
Polier (freiwillig) · Ortung („ja, über die Adresse“ / „ohne festen Ort“) · Baumaßnahme (freiwillig). Vorschau „So heißt die Baustelle überall:
25050 - Straße, PLZ Ort“. Danach sofort in der App wählbar. Soll-Stunden kommen nicht hier, sondern aus dem Ursprungs-Soll (`PC-62`).

**[Archivieren]** mit Rückfrage („in der App nicht mehr wählbar, Stunden bleiben“) und [Rückgängig] in der Erfolgsmeldung.
Schreiben dürfen alle Rollen mit Menüzugang (Lohn, OBL, Einkauf, GL) **[Klären]**, ob so gewollt.

## `PC-61` Baustellenarchiv (PDF 74) – [Kern]

- Suche; „n Baustellen im Archiv“.
- Tabelle: Kst., Adresse, Baumaßnahme, Bauleiter, Abgeschlossen (Datum), [Wiederherstellen].
- Archivierte Baustellen fehlen in der Baustellenauswahl der Mitarbeiter (`MA-03`); Stunden und Zuschläge bleiben auswertbar;
  Wiederherstellen z. B. für Gewährleistung.

## `PC-62` Projektkosten: Soll und Ist (PDF 75) – [Später]

Auswahl Baustelle oben rechts; „alle Beträge netto“; Maßnahme, Bauleiter, Stand.

1. **Kacheln:** Soll aktuell (Ursprung + Nachträge) · Ist gesamt (davon vorläufig) · Überschreitung · Verbraucht vom Soll (%, Ampel-Chip).
2. **Hinweis:** Monat X Lohn noch vorläufig – wartet auf den Lohnwert aus der Lohnabrechnung; bis dahin Stunden × Mittellohn.
3. **Übersicht vier Kostenarten** (Lohn, Material, Geräte, Nachunternehmer): Ursprungs-Soll, Nachträge, Soll aktuell, Ist, Rest,
   Verbraucht (Balken + Ampel). Offene Nachträge (angeboten) darunter. Ampel: „im Rahmen“ < 80 %, „Achtung“ 80–100 %, „über Soll“ > 100 % –
   dieselben Wörter sieht der Polier in der App.
4. **Ursprungs-Soll aus der Auftragskalkulation:** vier Eingabefelder, Summe, [Ursprungs-Soll speichern]; Chip „eingetragen“.
   Eintragen: GL, Oberbauleitung, Lohn; sonst „In dieser Ansicht nur lesen.“
   „Einmal je Baustelle eintragen. Änderungen am Auftrag laufen danach über Nachträge.“
5. **Nachträge**: Nr., Bezeichnung · Datum, Status, Lohn, Material, Geräte, NU, Summe. Anlegen ([+ Nachtrag anlegen]): Bauleiter und GL
   (auch Handy `B-13`); für alle anderen nur lesen.
   Nur „beauftragt“ zählt zum Soll.
6. **Ist: Monate:** Monat, Status (läuft / wartet auf Lohnwert / abgeschlossen), Stunden, Lohn (vorl.), Material, Geräte, NU, Summe.
   Bei „wartet auf Lohnwert“: [Monat abschließen] mit dem Lohnwert aus der Lohnabrechnung (Vorschlag = vorläufiger Wert).
   **Mittellohn** des laufenden Monats ist eingebbar ([Speichern]). Beides: Lohn, GL, Einkauf.
7. **Rechnungen (Material, Geräte, Nachunternehmer):** Gebucht, Monat (Marke „Nachbuchung“), Firma · Nr., Leistung, Art, Betrag, von.
   Buchen von Hand (Lohn, GL, Einkauf): Firma, Rechnungsnummer, Leistung, Art, Betrag, Monat; der Betrag erhöht das Ist des Monats;
   in einem abgeschlossenen Monat wird er als „Nachbuchung“ markiert.

## `PC-63` Auswertung je Baustelle (PDF 78) – [Später]

„Verwaltung, Geschäftsleitung, Bauleiter und Polier der Baustelle“.

- Filter: Baustelle; Zeitraum Diese Woche / laufender Monat / Vormonat; [Export Excel] ([Klären]: nicht gebaut).
- Kacheln: Stunden Monat (n Mitarbeiter) · Kalkulierte Lohnstunden (Soll, aus Kalkulation + Nachträge) · Ist seit Baubeginn · Verbrauch (%).
- **Soll-Ist seit Baubeginn:** Balken mit 80-%-Marke.
- **Tendenz:** Ist + disponiert (bis Ende nächster Woche) = Vorschau in % vom Soll; Warnung „Mit der aktuellen Disposition wird das Soll
  überschritten“ + [Zur Disposition] → `PC-70`. „Der Status ‚Verbrauch‘ richtet sich nur nach dem Ist.“
- **Stunden pro Woche** (Balken je KW) · **Aufteilung nach Gruppe** (Facharbeiter/Vorarbeiter, Helfer, Azubis).
- **Stunden je Mitarbeiter:** Name (Link → `PC-22`, nur für Verwaltung), Gruppe, Anteil, Stunden; [Stundennachweis für Bauherrn (PDF)]
  ([Klären]: nicht gebaut). Angestellte „umgelegt, keine Buchung auf die Kostenstelle“, zählen nicht ins Ist.

Kurzform derselben Zahlen: Tabellen „Meine Baustellen“ / „Alle Baustellen“ in `PC-30`, `PC-40`, `PC-50`, `PC-90` und auf dem Handy `P-13`, `B-11`.
→ **ein** Baustein „Baustellen-Kennzahlen“ (Ist, Soll, Verbrauch, disponiert, Vorschau).
