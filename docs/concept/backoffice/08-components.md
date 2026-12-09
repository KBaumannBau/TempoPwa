# 8 Bausteine (PC)

Was auf vielen PC-Seiten wiederkehrt. Einmal bauen, überall verwenden.

## Rahmen

| Baustein | Beschreibung |
|---|---|
| **Seitenleiste** | dunkel, Logo, Menü je Rolle (Einträge + eingerückte Unterpunkte), aktiver Eintrag hell hinterlegt, rote Zähler; unten Name, Rolle, [Auf dem Handy ansehen] (Polier/BL), [Abmelden] |
| **Seitenkopf** | Brotkrumen (mit „Stand …“ und Kontext), Titel, Unterzeile; rechts Hauptaktionen oder Umschalter |
| **Monatsumschalter** | Segment „Vormonat / laufender Monat“ (`PC-10`, `PC-11`) |
| **Wochennavigation** | [‹] KW … [›] [Heute] (`PC-70`) |

## Inhalt

| Baustein | Vorkommen | Beschreibung |
|---|---|---|
| **Kennzahl-Kachel** | `PC-24`, `PC-30`, `PC-62`, `PC-63`, `PC-81`, `PC-90` | Titel klein, Zahl groß, Unterzeile; optional Ampel-Chip |
| **Hinweisleiste** | überall | gelb (offen/vorläufig), blau (Info/Nachricht), rot (Konflikt/Pflicht vor Zahlung), grün (nichts offen) |
| **Zu-tun-Liste** | `PC-30`, `PC-40` | Zahl · Text · Unterzeile · Chip offen/erledigt · [öffnen ›] |
| **Datentabelle** | fast alle | Kopfzeile, Zeilen mit Name + Unterzeile, Zahlen rechtsbündig, Aktionsspalte |
| **Filter-Segmente + Suche** | `PC-10`, `PC-24`, `PC-60` | „Alle · …“ als Segment, Suchfeld, Sammelaktion rechts daneben |
| **Sammelaktion** | `PC-10`, `PC-31`, `PC-41`, `PC-42`, `PC-50` | „Alle ohne Hinweis … (n)“ – nur Zeilen ohne Hinweis; Rest einzeln |
| **Status-Chip** | überall | übernommen, freigegeben, liegt bei …, genehmigt, gemeldet, fehlt, hochgeladen/prüfen, gültig, abgelaufen, beauftragt, angeboten, läuft, wartet auf Lohnwert, abgeschlossen |
| **Ampel / Verbrauch** | Baustellen-Tabellen, `PC-62`, `PC-63` | < 80 % im Rahmen, 80–100 % Achtung, > 100 % über Soll; Balken + Chip; gleiche Wörter wie auf dem Handy |
| **Baustellen-Kennzahlen-Tabelle** | `PC-30`, `PC-40`, `PC-50`, `PC-90` | Baustelle, Bauleiter, Polier, Ist, Soll, Verbrauch, disponiert, Vorschau |
| **Freigabe-Tabelle je Baustelle** | `PC-31`, `PC-41`, (`PC-50`) | Abschnitt je Baustelle, Mitarbeiter, Tag und Zeiten, Stunden, Zuschläge, Hinweise, Aktionen |
| **Master-Detail** | `PC-03`, `PC-20`, `PC-21`, `PC-80` | Liste links mit Suche/Filter, Detail rechts in Karten |
| **Gültig-ab-Speichern** | `PC-20` | Datum „Änderung gültig ab“ + [Speichern], Änderungsverlauf |
| **Entscheidungsknöpfe** | `PC-50`, `PC-90` | [Ablehnen] (rot umrandet) · [Genehmigen] (grün) |
| **Pillen (Disposition)** | `PC-32`, `PC-70` | Person/Gerät, Varianten laut Legende, ½, ×, Drag & Drop |
| **Code-Vorschau** | `PC-10` | Monospace, dunkel, Leerzeichen sichtbar, „… n weitere Zeilen“ |
| **Mail-Vorschau** | `PC-11` | Text + [Text kopieren] · [Im Mailprogramm öffnen] · [Als versendet markieren] |
| **Protokoll-Tabelle** | `PC-03`, `PC-90`, `PC-21` | Zeit, Wer, Was, (Begründung) – nur anfügbar |
| **Export-Schaltfläche** | `PC-22`, `PC-63`, `PC-10` | PDF/Excel/Datei – PDF und Excel in der Demo nicht gebaut |
| **Vorschlag-Marke** | `PC-01`, `PC-25` | orange Marke „Vorschlag“ / „rechtlich prüfen“ an noch nicht bestätigten Werten – nur bis zur Klärung |

## Rechte, die die Oberfläche zeigt

Die Seiten zeigen viel Rechte-Logik in Hinweistexten. Sie gehört in die Datenbank (RLS) und die Voter, nicht nur in die Oberfläche:

- Administrator: keine Inhalte (Stunden, Abwesenheiten, Löhne, Kosten, NU-Sätze).
- Polier/Bauleiter: nur eigene Baustellen und Kolonne; keine Löhne einzelner, keine Standortdaten, keine Abwesenheitsgründe.
- Übersicht je Mitarbeiter: nur Verwaltung.
- NU-Stundensätze: nur Einkauf und Geschäftsleitung, ohne Protokoll und Export.
- Nachweise zu Krankheit/Arbeitsbefreiung: nur Büro.
- Vertretung Lohnbüro: zeitlich begrenzt, durch die Geschäftsleitung.
