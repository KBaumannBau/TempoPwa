# 6 Bausteine und Querschnitt (Handy)

Was auf vielen Handy-Bildschirmen wiederkehrt. Jeder Baustein wird einmal gebaut und von allen Rollen benutzt.

## Rahmen

| Baustein | Vorkommen | Beschreibung |
|---|---|---|
| **Kopf** | alle | Logo „K. BAUMANN“ auf Blau `#0077c8`; rechts Sprache (Globus + Kürzel, nur Mitarbeiter/NU) und Hilfe „?“ → `Z-07` |
| **Untere Leiste** | alle angemeldeten Seiten | 4–5 Tabs je Rolle, aktiver Tab blau, Zähler-Badge (rot) z. B. bei „Freigabe“ |
| **Zurück-Link** | Unterseiten | „‹ Ziel“ oben links (z. B. „‹ Stempeln“, „‹ Anträge“, „‹ Zurück zum Tag“) |
| **Seitentitel** | alle | groß, optional Unterzeile (Datum, Name) |
| **Schritt-Anzeige** | Tagesabschluss, Registrierung, Einführung | „Schritt x von n · Name“ + Balken |

## Inhalt

| Baustein | Vorkommen | Beschreibung |
|---|---|---|
| **Hinweis-Box** | überall | blau = Info/Link, gelb = bitte handeln, rot = Warnung/Sperre, grün = erledigt |
| **Kennzahlen-Leiste** | `MA-06`, `P-03`, `B-03` | 2–3 Werte nebeneinander (Gearbeitet/Soll/Konto, Arbeit/Pause/Wegezeit) |
| **Listenkarte mit Pfeil** | Mehr-Menüs, Zu-tun-Listen, Freigabe | Titel, Unterzeile, Status rechts, Pfeil → Detail; Gruppen-Überschriften |
| **Status-Chip** | Anträge, Freigabe, Kolonne | Text + Farbe: wartet, beim Polier, freigegeben, genehmigt, abgelehnt, abwesend bis … |
| **Status-Leiste Vorgang** | `MA-07` | abhakbare Stationen: gesendet → Polier → Bauleitung → Lohnbuchhaltung |
| **Stempel-Liste** | `P-03`, `B-03`, `MA-06` | Uhrzeit · Art · Abweichung (z. B. „ca. 400 m weg“) |
| **Zuschlag-Karte** | `MA-05`, `P-03` | Name, (Stunden), Beschreibung, „Wann gibt es das?“; beim Polier Bestätigen/Kürzen/Streichen |
| **Große Aktion** | `MA-01`, `NU-01` | grüne Fläche „Arbeitsbeginn“/„Start“; Zustände je Stempelstand |
| **Fußschaltfläche** | Formulare | eine Hauptaktion unten, grau bis gültig; Varianten Primär (blau), Freigeben (grün), Zurück/Ablehnen (rot umrandet) |
| **Umschalter (Segment)** | `MA-13`, `MA-14`, `Z-04`, `P-07` | 2–3 Optionen nebeneinander (Urlaub/Vom Konto, Ich/Mein Kind, Heute/Vortag) |
| **Tageswähler** | `P-07`, `P-09`, `P-10`, `P-12` | Chips mit Wochentag + Datum |
| **Baustellen-Wähler** | `P-02`, `P-10`, `P-12`, `P-13`, `B-02` | Auswahlfeld „Baustelle · x von n“, nur eigene Baustellen |
| **Grund-Chips + Freitext** | `MA-02`, `P-04`, `B-04` | vorgegebene Gründe als Chips, Pflichtfeld |
| **Pausen-Auswahl** | `P-07`, `P-09` | 0 / 30 / 45 / 60 Min., berechnete Arbeitszeit darunter |
| **Ziffernblock** | nur `P-08` (früher auch PIN-Sperre und PIN ändern) | 4 Punkte, 0–9, Löschen |
| **Datei aufnehmen** | `MA-17`, `NU-03` | Kamera/Foto, Upload in die getrennte Dateiablage |
| **Unterschriftsfeld** | `NU-03` | mit dem Finger unterschreiben |
| **Aufklapp-Liste** | `Z-03`, `Z-07`, `Z-08`, `NU-01` | Überschrift antippen, Text öffnet; „Alle öffnen“ |
| **Passwortfeld** | `Z-01`, `Z-02`, `MA-22` | Eingabe mit [Anzeigen]/[Verbergen]; „Neues Passwort“ zweimal mit Regeln und Fehlertext |
| **Fertig-Anzeige** | `MA-07`, `MA-22`, `P-08`, `P-11` | großer Haken, Titel, Text, [Fertig] |
| **Rückfrage** | Abmelden, Archivieren | Hinweis-Box mit [Abbrechen] / [Bestätigen] statt Browser-Dialog |
| **Verbindungsstatus** | `MA-01` | Punkt + „Online · alles gesendet“ / „Kein Netz · wird nachgesendet“ |

## Querschnittsfeatures

| Feature | Wo sichtbar | Hinweis |
|---|---|---|
| **Offline** | `MA-01` | Stempeln ohne Netz, Warteschlange (IndexedDB), Herkunft „nachgesendet“; verbindlich `docs/pwa/offline.md` |
| **Standortvergleich** | `MA-01`, `MA-02`, `P-03` | nur Ergebnis (Abstand, passt/weicht ab) speichern, nie den Ort; nicht für Angestellte und Baustellen ohne Ortung |
| **Mitteilungen/Push** | `MA-19`, Zähler in „Mehr“ | Push ohne persönliche Inhalte; Push in der Demo nicht gebaut |
| **Mehrsprachigkeit** | Mitarbeiter, NU | DE + en, fr, hr, it, pl, ro über `tx('…')`; Sprache an der Person gespeichert; Polier/Bauleiter nur Deutsch |
| **Hilfe-Texte** | „Wann gibt es das?“, Hilfe, FAQ | aus `texte/*.json`, Rechtstexte versioniert aus der Datenbank |
| **Rollen-Sichten** | überall | Polier/Bauleiter sehen nur eigene Baustellen und Kolonne, keine Gründe von Abwesenheiten, keine Standorte |
| **Vier-Augen-Regeln** | Freigabe | Server setzt durch: nie eigener Tag, wer erfasst gibt nicht frei, je Baustelle der eigene Polier |
| **Protokoll** | unsichtbar | jede Änderung als neuer Eintrag, Original bleibt |
