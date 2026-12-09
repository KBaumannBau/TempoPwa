# 2 Lohnbuchhaltung und Personal

Rolle Personal / HR / Lohn (Startseite `PC-10`), Geschäftsleitung sieht dasselbe. Abgeglichen mit TempoVibe 4e7da8a
(`screens/pc/Stunden.tsx`, `Personal.tsx`, `Auswertung.tsx`). Die Seiten sind das Ende der
Stunden-Kette ([Prozessketten](../process-chains.md#1-stunden-vom-stempeln-bis-zeiterfdat)).

```
Seitenleiste Lohn
├── Stunden                 PC-10   (Start)
│   └── Nachtstunden        PC-11
├── Mitarbeiter             PC-20
│   └── Mehrstunden Angest. PC-21
├── Baustellen …            → 04
├── Disposition, NU         → 05, 06
├── Abwesenheiten           PC-24
│   └── Betriebsurlaub      PC-25
└── Auswertung je Baustelle → 04
    ├── je Mitarbeiter      PC-22
    └── Helfer / NU         PC-81 → 06
```

## `PC-10` Stunden Monat (PDF 67) – [Kern]

Kopf: „Stand …“, Titel „Stunden Oktober 2026“, Monatsumschalter (Vormonat / laufender Monat), [Nachtstunden-Mail] → `PC-11`.
Unterzeile: Feiertage Bayern im Monat.

1. **Hinweis gelb:** „Noch nicht übernommen: 1 von 14 Gewerblichen und Azubis, 0 von 5 Angestellten. Der Export geht
   trotzdem: Offene Tage kommen als Nachtrag mit dem nächsten Export.“
2. **Karte Export:** „Export an die Lohnabrechnung: ZEITERF.DAT · 305 Zeilen bereit“ – [Export erstellen].
3. **Reiter:** Gewerbliche und Azubis (n offen) / Angestellte (n offen).
4. **Filter:** Alle · Übernahme möglich · Zu klären · Nicht übernommen; Suche; [Alle ohne Hinweis übernehmen (n)].
5. **Tabelle** je Mitarbeiter:

| Spalte | Inhalt |
|---|---|
| Mitarbeiter | Name, [Tage ansehen ›] (→ `PC-22` Stundenzettel) |
| Pers.-Nr. | |
| Ist | inkl. Urlaub/Krank |
| Differenz | zum Soll |
| Konto | Arbeitszeitkonto |
| Kontrolle (nicht im Export) | Wegezeit h · Verpflegung Tage · Nacht h |
| Freigabe und Übernahme | Chip „übernommen“ oder „freigegeben, übernehmen“ + [Übernehmen] |
| Zu klären / Lohn-Info | Hinweise aus der Freigabe |

6. Hinweistext: Wegezeit, Verpflegung und Nachtstunden gehen nicht in die Datei; die Lohnabrechnung rechnet Wegezeit
   und Verpflegung selbst; Nachtstunden per Mail; „Zu klären“-Zeilen werden einzeln und bewusst übernommen.
7. **Vorschau ZEITERF.DAT** (Teil 2–3): Feldschema `JJJJMMBBBBBBPPPPPTTKKKKKKKKSSSSYYVVVVV`, Zeilen mit
   Leerzeichen-Markierung, „… n weitere Zeilen“, Klartext-Liste („Name 01.10.: 8,50 h auf 25050“). Legende:
   J Jahr, M Monat, B Betriebsnummer, P Pers.-Nr. (5-stellig), T Tag, K Kostenstelle, S Stunden oder unbezahltes
   Symbol (U, UU, KK), Y bezahltes Symbol (K, S), V bezahlte Fehlstunden. Arbeit → Kostenstelle der Baustelle;
   Abwesenheit → 180 (gewerblich) bzw. 170 (Angestellte). Stunden über 9,99 gerundet und orange markiert.

Regeln: Export auf dem Server, 55 Zeichen, CRLF, Windows-1252; zweiter Export im selben Monat = Nachtrag;
Betriebsnummer in der Demo Platzhalter. „Letzten Export zurücknehmen“ ist nur ein Demo-Knopf [Demo].
Ändert sich ein schon übernommener oder exportierter Tag (Korrektur, Vorschlag, Widerspruch), verliert er die Übernahme, geht
zurück zum Polier, und die Lohnbuchhaltung sieht den Hinweis „nach der Übernahme geändert“.

Klickpfade:
- Monat abschließen: `PC-10 → Filter „Übernahme möglich“ → [Alle ohne Hinweis übernehmen] → „Zu klären“ einzeln prüfen → [Export erstellen]`
- Einzelner Mitarbeiter: `PC-10 → [Tage ansehen ›] → PC-22`

## `PC-11` Nachtstunden Monat (PDF 68) – [Kern]

- Definition: gearbeitete Zeit zwischen 20:00 und 05:00 Uhr, Pausen abgezogen; Schicht über Mitternacht zählt zum Tag des Beginns.
- Hinweis: Monat noch nicht abgeschlossen → Liste vorläufig, Link „Zur Übersicht Stunden“.
- Tabelle: Mitsenden (Checkbox), Pers.-Nr., Mitarbeiter, Datum, Kostenstelle, Arbeitszeit, Nachtstunden; Summe.
- Karte „Mail an die Lohnabrechnung (wird automatisch erstellt)“: Mailtext; [Text kopieren] · [Im Mailprogramm öffnen] ·
  [Als versendet markieren] (gesperrt, solange der Monat nicht abgeschlossen ist).

## `PC-20` Mitarbeiter-Stammdaten (PDF 69) – [Kern]

Links: Suche (Name oder Personalnummer), Liste „Mitarbeiter (n)“: Name, Pers.-Nr., Gruppe, Funktion, Marken („ohne App“, „gesperrt“).
Oben rechts: [+ Mitarbeiter anlegen].

Rechts, gewählte Person:

| Karte | Felder |
|---|---|
| Kopf | Name; **Änderung gültig ab** (Datum, frühestens 1. des nächsten offenen Monats) + [Speichern]; „Jede Änderung steht im Änderungsverlauf.“ |
| Beschäftigung | Personalnummer, Eintritt, Funktion, Freigabe der Stunden (z. B. „Polier, dann Bauleitung“), Austritt am, **Beschäftigtengruppe** Gewerblich (BRTV) / Angestellt (RTV) / Auszubildend – legt die Tarifregeln fest (Gewerblich: Sommer 41 h, Winter 38 h, Zuschläge nach Katalog, SIKOFlex-Konto max. 150 h, Ortung beim Stempeln) |
| Arbeitszeit | Tariflich (BRTV) / Abweichend (Teilzeit); Soll-Anzeige; Urlaubsanspruch pro Jahr (Arbeitstage, Schwerbehinderung 35) mit Rest/verplant/Konto; Kinder unter 12 (nur Geburtsmonat/-jahr) [+ Kind], Alleinerziehend; Kinderkrankentage-Hinweis |
| App-Zugang | Status-Chip (App aktiv · Brief verschickt · gesperrt · ohne App), Handynummer (freiwillig, nur Kontakt). Ohne Smartphone: Hinweis „Der Polier erfasst die Stunden. Bestätigt wird mit der PIN am Handy des Poliers.“ Aktionen: [Registrierungsbrief erstellen] bzw. [Neuen Brief erstellen (alter wird ungültig)] · bei aktivem Zugang [Passwort zurücksetzen (neuer Brief)] · [Brief anzeigen und drucken] (Musterbrief wie `Z-02`) · [Zugang sperren] (mit Rückfrage). „Brief erstellt am …, Einmal-Passwort gültig bis … und nur für die erste Anmeldung.“ |

Das PDF zeigt hier noch den alten Stand („Einladung drucken (QR-Code)“, „PIN zurücksetzen“, E-Mail für Einladung). TempoVibe hat das
auf das Brief-Verfahren umgestellt (oben). **[+ Mitarbeiter anlegen]**: Vorname, Nachname, Gruppe, Eintritt, E-Mail/Handy freiwillig;
„Die Personalnummer vergibt das System, sie ist der Benutzername.“ Danach Brief unter „App-Zugang“ erstellen.

Grundsatz: Nichts wird überschrieben – Stammdaten mit Gültigkeit ab, Verlauf im Protokoll.

## `PC-21` Mehrstunden Angestellte (PDF 70) – [Kern]

- Liste links: Angestellte mit Funktion und Stand (über 100 h rot).
- Rechts: Funktion, Wochenarbeitszeit, Name, „Aktueller Stand“, davon bestätigt; Tabelle Monat/Datum · Vorgang (Übertrag,
  Mehrstunden aus Freigabe, Auszahlung mit Gehalt) · Stunden · Stand danach · Erfasst von.
- Karte „Ausgleich buchen (nach Absprache)“: Auszahlung / Freizeitausgleich, Stunden, Mit Lohn/Gehalt für (Monat),
  Bemerkung/Absprache mit; [Auszahlung buchen].
- Ab 100 h: rote Meldung „Weitere Überstunden müssen von der Geschäftsleitung genehmigt werden. Einträge mit Mehrstunden gehen
  deshalb zusätzlich an die Geschäftsleitung.“; Hinweis auch in `PC-90`.

## `PC-22` Übersicht je Mitarbeiter (PDF 79) – [Kern]

„nur für die Verwaltung sichtbar“. Filter: Mitarbeiter, Monat; Reiter Stundenzettel / Arbeitszeitkonto; [Stundenzettel als PDF] ([Klären]: PDF nicht gebaut).

- Kennzahlen: Ist (gearbeitet + Abwesenheit), Soll (Arbeitstage), Konto heute.
- Tabelle je Tag: Datum, Beginn, Ende, Pause, Stunden, Baustelle, Zuschläge/Hinweis (Urlaub, Arbeitsbefreiung …).
- Fußtext: Aufzeichnung nach § 17 MiLoG bzw. § 19 AEntG; Aufbewahrung im Betrieb 8 Jahre (gesetzlich 2); nicht freigegebene Tage „vorläufig“.
- Reiter Arbeitszeitkonto: im PDF nicht gezeigt.

Einstieg: Menü „je Mitarbeiter“, `PC-10 → [Tage ansehen ›]`.

## `PC-24` Abwesenheiten (PDF 71) – [Kern]

Kopf: „Krankmeldungen, Urlaub, Arbeitsbefreiungen und Nachweise“; [Betriebsurlaub festlegen ›] → `PC-25`;
[+ Abwesenheit von Hand eintragen].

- Kacheln: Heute abwesend · Krank gemeldet (laufend/angekündigt) · Nachweis fehlt · Anträge offen (bei OBL oder GL).
- Filter: Alle · Krank · Urlaub und Frei · Arbeitsbefreiung · Nachweis offen.
- Tabelle: Mitarbeiter, Art, von–bis, Tage, Status (Chip, z. B. „Oberbauleitung ok · liegt bei der GL“, „liegt bei der
  Oberbauleitung“, „genehmigt“, „gemeldet“, Marke „heute abwesend“), Nachweis (–, „hochgeladen, prüfen“, „fehlt“),
  Quelle (App/Büro von Hand + Datum), Aktion: [Antrag ansehen ›] · [Nachweis gesehen] · [Erinnern] · [Entfernen] (nur von Hand eingetragene).
- Karten: „Krankmeldung ohne Diagnose“ (Bescheinigungen sieht nur das Büro) · „Automatisch weitergegeben“ (Disposition,
  Stundenübersicht; Export K/U/S; Urlaub genehmigen Bauleitung/GL, nicht das Büro).

**Text falsch:** Die Karte sagt „Urlaubsanträge genehmigen Bauleiter und Geschäftsleitung“ (so auch noch im TempoVibe-Code und in
`demo-app.md`). Der Code entscheidet aber über die **Oberbauleitung**, dann GL (`antragEntscheiden`, `CLAUDE.md`). In Tempo den Text anpassen.

## `PC-25` Betriebsurlaub festlegen (PDF 72) – [Kern]

1. **Zeitraum:** Von, Bis → „Benötigte Urlaubstage“ (Werktage ohne Feiertage). Hinweis zu Feiertagen und 24./31.12.
2. **Regeln je Gruppe:** Gewerbliche (24./31.12. arbeitsfrei ohne Lohn; Wahl in der App: Urlaubstag, unbezahlt, vom Konto
   solange ≥ 50 h bleiben) · Angestellte und Poliere (gilt als gearbeitet) · Azubis (wie Angestellte, kein Konto).
   Je Gruppe: Urlaubstage nötig, Stunden je Tag (vom Konto).
3. **Mitarbeiter-Prüfung:** Zähler (Urlaub reicht oder zugestimmt · Zustimmung offen · Klärung nötig); Tabelle Mitarbeiter,
   Gruppe, Resturlaub, fehlende Tage, Vorschlag, Konto danach, Status, Wahl 24./31.12. (aus `MA-16`).
   Regeltext: keine Minusstunden; Rest vom Konto nur mit Zustimmung; sonst klärt das Büro einzeln („rechtlich prüfen“).
4. [Für alle verbindlich festlegen]; „Ankündigung mindestens [FRIST] vorher“ („rechtlich prüfen“).
5. **Feiertage Bayern** (Jahr umschaltbar): Datum, Name, Feiertagslohn / fällt aufs Wochenende. Hinweis Mariä Himmelfahrt
   am Betriebssitz, 24./31.12. tariflich frei, Buß- und Bettag kein Feiertag. Automatisch berechnet.

Die Feiertagsliste ist eigentlich eine Stammdaten-Ansicht und könnte eine eigene Seite werden.
