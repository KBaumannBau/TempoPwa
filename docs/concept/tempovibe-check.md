# Abgleich mit TempoVibe

Stand: 26.11.2026, Abschnitt 1 ergänzt am 11.12.2026 (TempoVibe 75c88bf) · TempoVibe-Code Commit 4e7da8a (13.11.2026) gegen das PDF (Commit 64f44b7, 11.11.2026).
Alle [Klären]-Punkte aus der ersten Fassung dieser Doku wurden am Code geprüft. Ergebnis: beantwortet (mit Quelle),
Abweichung im Code selbst oder weiter offen.

## 1. Was sich seit dem PDF geändert hat

| Commit | Änderung | betrifft |
|---|---|---|
| af4cd45 | Zuschläge nach § 6 BRTV, eindeutige Info-Texte, Art und Stunden je Zuschlag, Ausschlüsse | `MA-05`, `P-03` |
| d9dc7d6 | Tagesabschluss: Zuschläge vor „Tag prüfen“, Fahrt-Schritt entfernt (alte Adresse leitet weiter) | `MA-05`, `MA-06`, PDF 15 |
| 29108f6 | Onboarding mit Registrierungsbrief und Einmal-Passwort; Anmelden mit Passwort statt PIN; „Passwort ändern“ statt „PIN ändern“; Brief im Büro erstellen | `Z-01`, `Z-02`, `Z-05`, `MA-22`, `PC-20` |

Die Bildschirme im PDF zu diesen Punkten sind damit veraltet. Die Doku beschreibt den Stand des Codes.

### Seit dem Abgleich (4e7da8a → 75c88bf, 13.11.–09.12.2026)

Die Konzept-Doku unter `tempo/` und `backoffice/` beschreibt noch 4e7da8a. Nachziehen: Beads `tempo-6di.8`.
Welche Phase des [Gesamtplans](../roadmap.md) die Änderung aufnimmt, steht in der letzten Spalte.

| Commit | Änderung | Phase |
|---|---|---|
| c8f008a, 2d57ec4 | **Pausen:** fehlende gesetzliche Pause (§ 4 ArbZG, Blöcke ab 15 Min.) wird automatisch abgezogen, auch bei Helfern; Knopf Raucherpause | 2 |
| 030637b | **Vorarbeiter** als verantwortlicher Polier einer Baustelle bekommt die Polier-Oberfläche (`appRolle`); keine Spalte „Vorarbeiter“ je Baustelle | 1 |
| a86831b | **Krankmeldung** ist Vorab-Meldung: „unbestätigt“, Pflicht-Haken, Anruf beim direkten Vorgesetzten (mit Eskalation), „Gespräch geführt“, Büro-Markierungen, Krankschreibung ab Tag 1 je Person | 4 |
| 3a167b6 | **Mitarbeiter-App gekürzt:** Mehr nur Ausweis, Hilfe, Datenschutz, Sicherheit; Hilfe mit FAQ und Einführung (`/faq` leitet um); Anträge mit zwei Knöpfen; Woche mit Soll und +/−; vergessenes Arbeitsende (`SCHICHT_MAX_H` 16 h) | 2, 3 |
| 04c3252 | **Polier/Bauleitung gekürzt:** Einstieg „Stunden für andere“ (`/p/stunden`), „Schon freigegeben“ nach Tagen, Bauleitung unten „Meine Zeit“ | 2 |
| 45567a1 | **PC:** Reiter statt Unterpunkte (Nachtstunden in Stunden, Betriebsurlaub in Abwesenheiten, Archiv in Baustellen); „gilt ab“ nur bei Gruppe/Arbeitszeit | 1, 2 |
| 24b89dd, 148106e | Demo-Daten realistisch; Altlasten entfernt (`AlteFahrt`, `fahrtSetzen`, Rollen je Baustelle als eigene Liste) | – |
| 30e3d59 | **Klick-Tests** (Playwright, feste Uhr 25.11.2026, Vergleichsdatei ZEITERF.DAT) | 1 |
| e5b810f, 6ea1e39, 6781e32 | **Gemeinsame Bausteine** für Polier und Bauleitung auf Handy und PC (`components/Leitung.tsx`), `ZeitFeld`, `Hinweis`, `LinkZeile` | 1, 2 |
| 4ccf8e4 | **Disposition mit Zeitstrahl** (Uhrzeiten, Termine, Abwesenheiten inkl. Berufsschule, Farben nach Art, Konflikte, große Betriebe); Schema-Vorschlag `einteilung.von/bis`, `termin`, `person.berufsschule` (nicht abgestimmt); **PC-Seitenmuster** (Seite Stunden) | 5, 1 |
| 75c88bf | **Rechte an einer Stelle** (`rechte.ts`, `docs/rechte.md`, Entscheidungen 09.12.2026) und in den Aktionen (`schutz.ts`); **Tagesstatus** nur über feste Schritte (`tagstatus.ts`); **Arbeitskorb** je Rolle (`aufgaben.ts`); Sammel-Freigabe nur ohne Auffälligkeit; Stunden erfassen für Büro und Einkauf, nicht für GL und Admin; Raucherpause mit einem Tipp (5 Min.); helles PC-Design über Variablen; Datensatz „großer Betrieb“; Fachlogik-Tests (Vitest) | 1, 2 |

Neue Fachlogik-Dateien in TempoVibe: `rechte.ts`, `schutz.ts`, `tagstatus.ts`, `aufgaben.ts`, `seedGross.ts`,
Tests unter `src/domain/tests/`. Neue Bausteine: `components/Leitung.tsx`, `components/Krank.tsx`,
`screens/pc/Zeitstrahl.tsx`. Neue Doku: `docs/rechte.md`.

## 2. Beantwortete Fragen

### Tempo (Handy)

| Frage | Antwort aus TempoVibe | Quelle |
|---|---|---|
| Stempel-Zustände von `MA-01` | Vier Zustände: **aus** (Arbeitsbeginn), **Arbeit** (läuft seit, Zeitzähler, Pausen bisher, [Baustelle wechseln], [Pause], [Arbeitsende]), **Pause** (Pause seit, [Weiter arbeiten]), **fertig** („Feierabend“, Zeiten, [Tag prüfen und senden] bzw. „Gesendet. Dein Tag liegt beim Polier.“). Hinweis „Vortag noch nicht gesendet“. Ohne Netz: „Kein Netz · wird nachgesendet“. | `ma/Stempeln.tsx` · `Heute` |
| Wohin führt „Eine Zeit fehlt oder ist falsch“? | → `MA-04` Stempeln vergessen | `ma/Tag.tsx` |
| Wer erfasst die Stunden je Zuschlag? | Der Mitarbeiter: je Zuschlag Art (falls mehrere) und Stunden; Warnung, wenn mehr Stunden als der Arbeitstag; Warnung bei Zuschlägen, die es nicht zusammen gibt. Der Polier bestätigt, kürzt oder streicht. | `ma/Tag.tsx` · `Zuschlaege` |
| Wer bekommt den Zuschlagsschritt? | Nur gewerbliche Mitarbeiter, nicht Poliere; Angestellte, Azubis und NU-Personen gehen direkt zu „Tag prüfen“ bzw. senden. | `sel.ts` · `hatZuschlaege` |
| PIN ändern | Heißt jetzt **Passwort ändern** (bisheriges Passwort, dann neues zweimal). Gleiche Adresse `/ma/pin`. | `ma/Rest.tsx` · `Pin` |
| Abmelden in „Mehr“ | Vorhanden: [Auf diesem Handy abmelden] mit Rückfrage. „App sperren“ gibt es in TempoVibe nicht, das ist eine Ergänzung von Tempo (`authentication.md`). | `ma/Rest.tsx` · `Demo` |
| Sprache | Globus im Kopf; die gewählte Sprache wird an der Person gespeichert und gilt auf jedem Gerät. Kein eigener Menüeintrag nötig. | `Rahmen.tsx` · `Kopf` |
| Mitteilungen verlinken auf den Vorgang? | Ja, jede Mitteilung hat ein Ziel (z. B. Tag prüfen, Anträge) und wird beim Antippen gelesen. | `ma/Extra.tsx` · `Mitteilungen` |
| Ausweis eintragen: Felder | Person (NU-Personen, heute auf der Baustelle eingeteilt) → Art (Personalausweis, Reisepass, Aufenthaltstitel) · gültig bis · Staatsangehörigkeit · Häkchen „im Original gesehen, Foto passt“. Abgelaufene Ausweise lassen sich nicht speichern. | `ma/Extra.tsx` · `AusweisSichtung` |
| Ausweis eintragen: wer | In der Demo jeder eigene Mitarbeiter („Ausweis eines Kollegen eintragen“) und der Polier. | `ma/Rest.tsx`, `polier/Kolonne.tsx` |
| Ausfall melden: Inhalt | Baustelle · Art (Schlechtwetter / anderer Ausfall) · ab wann · Betroffene (alle Anwesenden vorausgewählt, abwählbar) → Meldung an die Lohnbuchhaltung. Nur 01.12.–31.03. | `polier/Kolonne.tsx` · `PAusfall` |
| Zeit korrigieren: auch hinzufügen? | Nein. Korrigiert wird nur eine vorhandene Stempelung. Fehlende Zeiten kommen über „Stempeln vergessen“ (Vorschlag) oder „Zeiten nachtragen“. | `store.tsx` · `zeitKorrigieren` |
| Pause zu kurz | Beim Freigeben verlangt der Polier eine Begründung (Chips + Freitext, Pflicht); sie erscheint beim Bauleiter. Regel: ab 6 h 30 Min., ab 9 h 45 Min. | `polier/Freigabe.tsx`, `ma/Tag.tsx` |
| Schon freigegeben: Umfang | die letzten 30 Tage, die dieser Polier freigegeben hat, mit Stand (bei Bauleitung / beim anderen Polier / an Lohnbuchhaltung) | `polier/Freigabe.tsx` · `PFreigegeben` |
| Helfer/NU: Zeiten | je Person Beginn, Ende, Pause (0/30/45/60), Stunden berechnet; Vorbelegung 07:00–16:00, 60 Min. | `polier/Kolonne.tsx` · `PHelfer` |
| Nachgetragene Zeiten bestätigen | Der Mitarbeiter bekommt eine Mitteilung, prüft den Tag in `MA-06` (Hinweis „Dein Polier hat diese Zeiten nachgetragen“) und sendet ihn selbst. Der nachtragende Polier gilt dabei als schon freigegeben; der Tag geht an die Bauleitung. | `store.tsx` · `zeitenErfassen`, `tagSenden` |
| PIN-Bestätigung | Nach richtiger PIN gilt die Polier-Stufe als erledigt; der Tag liegt bei der Bauleitung. | `store.tsx` · `mitPinBestaetigt` |
| Bauleiter: Korrektur oder Zuschläge? | Nein, nur [Freigeben] und [Zurück an Polier] (Zurück nur bei Tagen, die ein Polier freigegeben hat). | `bau/Bauleitung.tsx` · `BTag` |
| Bauleiter: Gegenzeichnen ablehnen? | Kein Ablehnen. Einzelne Einträge lassen sich abwählen; sie bleiben offen. | `bau/Bauleitung.tsx` · `BGegenzeichnen` |
| Mehrstundenkonto des Bauleiters | Eintrag „Mein Mehrstundenkonto“ führt auf das Konto `MA-11` (für Angestellte als Mehrstundenkonto). | `bau/Bauleitung.tsx` · `BMehr` |
| NU: Tagesabschluss | Nach Arbeitsende direkt [Tag an Polier senden], ohne Zuschläge und ohne Prüfschritt. | `nu/Nu.tsx` · `NuHeute` |
| NU: „Falsche Baustelle?“ | Aufklapptext: Wechseln geht nicht, Polier anrufen; Knopf [Falsche Baustelle melden] → Nachricht erscheint oben in der Disposition. Ohne Einteilung ist [Start] gesperrt. | `nu/Nu.tsx` |
| NU: Registrierung | Wie Mitarbeiter mit Registrierungsbrief (Musterbrief für NU-Person in `Z-02`). Aber siehe Abschnitt 3. | `Zugang.tsx` |
| Einführung: Inhalte | Mitarbeiter 10 Schritte (Willkommen, Anmelden, Arbeitsbeginn/-ende, Pause und Wechsel, Standort, Tag prüfen und absenden, Polier prüft, Kalender und Konto, Urlaub und Krank, Hilfe und Sprache); NU 5 Schritte (Willkommen, Start/Pause/Ende, Tag senden, Nachweise, Mindestlohn) | `ma/Extra.tsx` · `Intro` |

### Backoffice (PC)

| Frage | Antwort aus TempoVibe | Quelle |
|---|---|---|
| Startseite je Rolle | Lohn → Stunden · GL → Übersicht GL · Admin → Benutzer und Rollen · Polier → Übersicht · Bauleiter → Übersicht · Oberbauleitung → Tage der Bauleiter · **Einkauf → Nachunternehmer** | `Pc.tsx` · `pcStart` |
| Passwort vergessen (PC) | E-Mail eintragen → Link per E-Mail, gilt 30 Minuten und einmal (Vorschlag) | `pc/Login.tsx` |
| Einladung PC-Benutzer | Administrator legt an → E-Mail-Einladung, Link 7 Tage | `pc/Leitung.tsx` · `PcAdmin` |
| Einladung gewerbliche Mitarbeiter | Lohn in `PC-20`: [Registrierungsbrief erstellen] · [Neuen Brief erstellen (alter wird ungültig)] · [Passwort zurücksetzen (neuer Brief)] · [Brief anzeigen und drucken] · [Zugang sperren]; Personalnummer vergibt das System, sie ist der Benutzername | `pc/Personal.tsx` |
| Schreibrechte Lohn auf Baustellen/Disposition/NU | **Disposition:** nur Oberbauleitung und Bauleiter bedienen, alle anderen „nur lesen“. **Nachunternehmer:** ändern nur Einkauf und GL; andere sehen die Seite ohne Stundensätze. **Baustellen:** anlegen/zuordnen/archivieren alle mit Menüzugang (Lohn, GL, OBL, Einkauf) – keine weitere Prüfung. | `pc/Disposition.tsx`, `pc/Nu.tsx`, `pc/Baustellen.tsx` |
| Projektkosten: wer trägt was ein? | **Ursprungs-Soll:** GL, Oberbauleitung, Lohn. **Nachträge:** Bauleiter, GL (auch Handy `B-13`). **Monat abschließen mit Lohnwert, Mittellohn, Rechnungen buchen:** Lohn, GL, Einkauf. Bauleiter sieht nur eigene Baustellen. | `pc/Baustellen.tsx` · `PcProjektkosten` |
| Rechnungen | von Hand: Firma, Nr., Leistung, Art (Material/Geräte/NU), Betrag, Monat; in abgeschlossenen Monat = „Nachbuchung“ | `pc/Baustellen.tsx` · `Rechnungen` |
| Baustelle anlegen: Felder | Kostenstelle (3–5 Ziffern, eindeutig, auch gegen Archiv) · Straße/Hausnummer · PLZ (5 Ziffern) · Ort · Bauleiter (Pflicht) · Polier (freiwillig) · Ortung ja/ohne festen Ort · Baumaßnahme (freiwillig). Sofort in der App wählbar. Archivieren mit Rückfrage und „Rückgängig“. | `pc/Baustellen.tsx` · `Anlegen` |
| Widersprüche: Entscheidung | [Korrektur bleibt] / [Ursprüngliche Zeit gilt] (neue Korrektur, alte bleibt). Bauleiter kann den Tag erst nach der Entscheidung freigeben. | `store.tsx` · `widerspruchEntscheiden`, `bauleitungFreigeben` |
| Anträge ablehnen | Oberbauleitung und GL: Grund ist Pflicht, geht an den Mitarbeiter (GL: auch an die OBL). Arbeitsbefreiung: [Genehmigen (Vorbehalt)]. | `pc/Leitung.tsx` |
| GL-Kacheln | sind Links: Stunden → `PC-10`, Abwesend → `PC-24`, Konten > 150 h → `PC-22`, NU mit Warnung → `PC-80`, Betriebsurlaub → `PC-25` | `pc/Leitung.tsx` · `PcGl` |
| Oberbauleitung wechseln | Die bisherige Oberbauleitung wird als Bauleiter geführt. | `store.tsx` · `oberbauleitungSetzen` |
| Mehrstunden ab 100 h | Einträge mit Mehrstunden gehen zusätzlich an die GL. | `pc/Personal.tsx` |
| Export zurücknehmen | nur Demo-Knopf, kein Teil des Konzepts | `pc/Stunden.tsx` |
| Polier am PC: „Stunden heute schreiben“ | Link auf das Handy-Formular `P-10` | `pc/Leitung.tsx` |
| Zuschläge am PC | Polier am PC: nur ok / streichen; „Kürzen“ gibt es nur auf dem Handy | `pc/Leitung.tsx` |
| Mehrere Prüfer bei Baustellenwechsel | Der Tag geht erst weiter, wenn **alle** zuständigen Poliere bzw. Bauleiter freigegeben haben. | `store.tsx` · `nachPolierStufe`, `nachBauleitungsStufe` |
| Änderung nach der Übernahme | Ändert sich ein schon übernommener/exportierter Tag, geht er zurück zum Polier, und die Lohnbuchhaltung bekommt den Hinweis „nach der Übernahme geändert“. | `store.tsx` · `geaendert` |

## 3. Widersprüche im TempoVibe-Code selbst

| Punkt | Widerspruch | Vorschlag |
|---|---|---|
| Wer entscheidet Urlaub | Text in `PC-24` und `demo-app.md` (Kette 2): „Bauleiter genehmigt“. Code (`antragEntscheiden`), CLAUDE.md, `PC-50`, `B-07`: **Oberbauleitung**, dann GL. | Oberbauleitung gilt; Text in `PC-24` anpassen. Der Status heißt im Code noch `bauleitung_ok`. |
| NU-Person einladen | `Z-02` zeigt einen Brief für NU-Personen; `PC-80` [Einladen] sagt „Der Code geht an den Polier der Baustelle“. | Brief wie bei eigenen Mitarbeitern; NU-Personen brauchen dafür einen Benutzernamen (keine Personalnummer). **[Klären]** |
| Abwesenheiten-Text | „Urlaubsanträge genehmigen Bauleiter und Geschäftsleitung, nicht das Büro.“ | siehe erste Zeile |

## 4. Weiter offen (nicht aus TempoVibe zu klären)

1. **Zweiter Faktor am PC:** TempoVibe „gibt es nicht“, Tempo-`CLAUDE.md` „TOTP/Passkey laut Schema“.
2. **PIN-Fehlversuche** bei `P-08`: in der Demo unbegrenzt. Vorschlag: wie Anmeldung, 5 Versuche, dann 15 Minuten.
3. **Rollen „Buchhaltung“ und „kaufm. Leitung“:** werden in Texten genannt (Vertretung, Änderungsprotokoll), es gibt sie aber nicht als Rolle.
4. **Benutzername für NU-Personen** (siehe Abschnitt 3).
5. **Ausweis eintragen:** Sollen wirklich alle eigenen Mitarbeiter Ausweise von NU-Personen eintragen dürfen oder nur Polier/Vorarbeiter?
6. **Überschneidungen in der Kolonne** („gleichzeitig frei“) sieht nur der Bauleiter (`B-08`), nicht die entscheidende Oberbauleitung (`PC-50`). Vorschlag: auch dort zeigen.
7. **Zuschläge kürzen am PC** fehlt; Vorschlag: wie auf dem Handy.
8. **Schreibrechte Baustellen:** In der Demo darf jeder mit Menüzugang (auch Lohn, Einkauf) Baustellen anlegen und zuordnen. So gewollt?
9. **Nachricht an die Verwaltung vom Handy:** In TempoVibe nur am PC (Polier) und für NU-Personen („falsche Baustelle“). `porting-status.md` nennt sie unter Hilfe – dort gibt es sie nicht.
10. Unverändert aus TempoVibe offen: E-Mail und Push, Abruf der Krankschreibung, PDF (Stundenzettel, Bauherren-Nachweis), Excel-Export, Format ZEITERF.DAT, Fristen und Texte mit „Vorschlag“/„rechtlich prüfen“.
