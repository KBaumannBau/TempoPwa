# 2 Mitarbeiter (Handy)

PDF-Abschnitt „Handy: Mitarbeiter“ (Nr. 9–32), abgeglichen mit TempoVibe 4e7da8a (`screens/ma/*`). Gilt für gewerbliche Mitarbeiter, Vorarbeiter und Azubis;
Polier und Bauleiter nutzen dieselben Bildschirme für ihre eigene Zeit.

## Navigation

```mermaid
flowchart TD
  subgraph Tabs
    T1[Stempeln<br/>MA-01]
    T2[Einteilung<br/>MA-09]
    T3[Konto<br/>MA-11]
    T4[Anträge<br/>MA-12]
    T5[Mehr<br/>MA-20]
  end
  T1 --> MA02[MA-02 Standort weicht ab]
  T1 --> MA03[MA-03 Baustelle wählen]
  T1 --> MA04[MA-04 Stempeln vergessen]
  T1 -->|Feierabend| MA05[MA-05 Zuschläge<br/>nur gewerblich] --> MA06[MA-06 Prüfen und senden] --> MA07[MA-07 Gesendet]
  T1 -->|Hinweis Korrektur| MA08[MA-08 Korrektur vom Polier]
  T1 -->|Hinweis Mitteilungen| MA19[MA-19 Mitteilungen]
  T2 --> MA10[MA-10 Woche/Kalender]
  T4 --> MA13[MA-13 Frei nehmen]
  T4 --> MA14[MA-14 Krank melden]
  T4 --> MA15[MA-15 Arbeitsbefreiung]
  T4 --> MA16[MA-16 Betriebsurlaub]
  T4 --> MA17[MA-17 Nachweis nachreichen]
  T4 --> MA18[MA-18 Meine Krankmeldung]
  T5 --> MA19
  T5 --> MA21[MA-21 Meine Geräte]
  T5 --> MA22[MA-22 Passwort ändern]
  T5 --> MA23[MA-23 Ausweis eintragen]
  T5 --> HZ[Z-07 Hilfe · Z-08 FAQ · Z-04 Einführung · Z-03 Datenschutz]
```

## Tab „Stempeln“

### `MA-01` Heute (PDF 9) – [Kern]

Startseite des Mitarbeiters.

| Element | Inhalt | Aktion |
|---|---|---|
| Kopfzeile | Wochentag, Datum, „Soll 8,5 h“, Gruß mit Vornamen | – |
| Hinweis blau | „2 neue Mitteilungen“ | → `MA-19` |
| Hinweis gelb | „Dein Polier hat einen Tag korrigiert. Bitte ansehen und bestätigen oder widersprechen.“ | → `MA-08` |
| Karte Baustelle | „Laut Einteilung · Standort passt“, Kostenstelle + Adresse, zuständiger Polier | [Andere Baustelle wählen] → `MA-03` |
| Große Schaltfläche | „Arbeitsbeginn“ (grün) | Stempelung; bei Abweichung → `MA-02` |
| Info | „Dein Standort wird nur beim Tippen mit der Baustelle verglichen und nicht gespeichert.“ | – |
| Fußzeile | Verbindungsstatus „Online · alles gesendet“ | [Stempeln vergessen?] → `MA-04` |

Zustände (PDF zeigt nur den ersten, TempoVibe `Heute` hat alle vier):

| Zustand | Inhalt | Aktionen |
|---|---|---|
| **aus** | wie oben | [Arbeitsbeginn] |
| **Arbeit** | „Arbeitszeit läuft seit 07:02“, Zeitzähler, „Pausen bisher n Min.“, Baustelle | [Baustelle wechseln] → `MA-03`, [Pause], [Arbeitsende] |
| **Pause** | „Pause seit 12:00“, Zähler, „gearbeitet …“ | [Weiter arbeiten] |
| **fertig** | „Feierabend, …“, Zeiten, Pause, gearbeitet/Soll | [Tag prüfen und senden] → `MA-05`/`MA-06`; gesendet: „Dein Tag liegt beim Polier.“ |

Weitere Hinweise oben: „Vortag … ist noch nicht gesendet. Jetzt prüfen und senden.“ Ohne Netz: „Kein Netz · wird
nachgesendet“ bzw. „Deine Zeiten sind auf dem Handy gespeichert“; Herkunft der Stempelung „nachgesendet“.
Angestellte: Karte „Angestellt · ohne Ortung“, kein Standortvergleich.

### `MA-02` Standort weicht ab (PDF 10) – [Kern]

„Du bist ca. 400 m von der Baustelle entfernt. Deine Zeit für ‚Beginn‘ wird trotzdem gespeichert. Sag kurz, warum.“

- Grund wählen (Pflicht): Material geholt oder gebracht · Arbeit außerhalb des Baufelds · Ortung ungenau · Anderer Grund (Freitext).
- [Beginn speichern] (erst aktiv mit Grund), [Andere Baustelle wählen] → `MA-03`.
- „Der Polier sieht nur den Abstand und deinen Grund, keine Karte.“ → in `P-03` als Hinweis „ca. 400 m weg“.
- Gilt für jede Stempelung (Beginn, Pause, Wechsel, Ende). Angestellte werden nicht geortet; Baustellen „ohne Ortung“ (z. B. Lager) ebenso nicht.

### `MA-03` Baustelle wählen / wechseln (PDF 11) – [Kern]

- Suche nach Kostenstelle, Straße oder Ort; Liste aktiver Baustellen (archivierte nicht), Markierung „laut Einteilung“.
- Wird eine andere als die eingeteilte gewählt: **Grund Pflicht** (Einteilung geändert · Ortung klappt nicht · Material holen · Anderer Grund).
- Vor Beginn: [Diese Baustelle nehmen] → zurück zu `MA-01` (Karte „Von Hand gewählt“).
- Während der Arbeit: Titel „Baustelle wechseln“, [Jetzt Baustelle wechseln]; „Tippe bei der Abfahrt. Die Zeit bis jetzt zählt für die
  bisherige Baustelle, ab jetzt für die neue.“
- „Der Polier sieht, dass du von Hand gewählt hast.“ Bei Wechsel geben die Poliere beider Baustellen jeweils ihren Teil frei.

### `MA-04` Stempeln vergessen (PDF 12) – [Kern]

- Tag wählen: Heute / Vortag.
- „Was hast du vergessen?“ – eins von drei: Beginn war um … · Ende war um … · Pause war von … bis …; dann Uhrzeit(en).
- [An den Polier senden] → Bestätigung „Gemeldet. Dein Polier bekommt einen fertigen Vorschlag …“.
- Ziel: `P-05` (bzw. `B-06`, wenn der Melder Polier ist oder die Baustelle keinen Polier hat).
- Übernimmt der Polier und der Tag ist noch offen, bekommt der Mitarbeiter die Mitteilung „Prüfe den Tag und sende ihn“.
- Einstiege: `MA-01 [Stempeln vergessen?]`, `MA-20 Mehr → Stempeln vergessen melden` [Doppelt],
  `MA-06 [Eine Zeit fehlt oder ist falsch]`.

## Tagesabschluss

Nach „Arbeitsende“ zwei Schritte (Festlegung Auftraggeber, so in TempoVibe umgesetzt). Das PDF zeigt noch drei („Zeiten → Zuschläge → Fahrt“).

```
Feierabend → [Tag prüfen und senden]
  gewerblich (nicht Polier): MA-05 Zuschläge (Schritt 1 von 2) → MA-06 Prüfen und senden (Schritt 2 von 2) → MA-07
  Angestellte, Azubis:       MA-06 Prüfen und senden (ohne Schrittanzeige) → MA-07
```

Ist der Tag noch nicht beendet, zeigen beide Schritte „Der Tag ist noch nicht beendet“ mit [Eine Zeit fehlt oder ist falsch] und [Zum Stempeln].
Ist er schon gesendet, leiten sie auf `MA-07` um.

### `MA-05` Was ist heute angefallen? (PDF 14) – [Kern]

- „Schritt 1 von 2 · Zuschläge“, „Die häufigsten auf deiner Baustelle“; [Weitere Zuschläge anzeigen (n)].
- Je Zuschlag eine Karte: antippen = gewählt; „Wann gibt es das?“ (Info-Text nach § 6 BRTV: eindeutig, wann bezahlt wird und wann nicht).
- Gewählt: **Welche Art?** (falls der Zuschlag Arten hat) und **Stunden** (Vorgabe 1).
- Warnungen: mehr Stunden als der Arbeitstag (sperrt „Weiter“) · zwei Zuschläge, die es nicht zusammen gibt (Polier prüft).
- Hinweis: nur für die Stunden mit der Arbeit und nur mit Schutzausrüstung; „Der Polier prüft deine Zuschläge.“
- [Weiter ohne Zuschlag] / [Weiter mit n Zuschlägen] → `MA-06`.
- Fachlogik (Katalog, Arten, Ausschlüsse): TempoVibe `domain/zuschlaege.ts` → Server.

### `MA-06` Tag prüfen und senden (PDF 13, alter Stand) – [Kern]

- [‹ Zuschläge] (nur gewerblich), „Schritt 2 von 2 · Tag prüfen“, Datum.
- Hinweis bei nachgetragenen Zeiten: „Dein Polier … hat diese Zeiten nachgetragen. Prüfe sie und sende den Tag.“
- Liste der Stempelungen: Uhrzeit, Art, „(vom Polier)“ bei Korrektur, „Standort passt“ / „weicht ab, begründet“.
- Kennzahlen: Gearbeitet · Soll · Konto.
- Warnung „Zu wenig Pause“ (ab 6 h 30 Min., ab 9 h 45 Min.; der Polier bekommt einen Hinweis).
- Karte Zuschläge mit [ändern] → `MA-05`.
- [Eine Zeit fehlt oder ist falsch] → `MA-04`.
- „Fahrtkosten, Verpflegung und Wegezeit trägst du nicht ein …“
- „Mit dem Senden bestätigst du, dass Beginn, Ende, Pausen und Zuschläge stimmen.“ – [Tag an Polier … senden] → `MA-07`.

### PDF 15 Fahrt und Verpflegung – [Entfällt]

Wegezeit, Verpflegungszuschuss, Übernachtung trägt der Mitarbeiter **nicht** ein; die Lohnbuchhaltung ermittelt sie
aus Zeiten und Baustelle (`CLAUDE.md`). Die Werte erscheinen nur zur Kontrolle in `PC-10`. In TempoVibe leitet die alte
Adresse auf `MA-06` weiter.

### `MA-07` Tag ist gesendet (PDF 16) – [Kern]

- Haken, „Montag, 09.11. ist gesendet“, Baustelle und Stunden, „Ändert jemand etwas, siehst du es hier und kannst widersprechen.“
- Status-Leiste: Von dir gesendet ✓ · Polier · Bauleitung · Lohnbuchhaltung.
- Arbeitszeitkonto nach diesem Tag.
- [Fertig] → `MA-01`.

### `MA-08` Korrektur vom Polier (PDF 17) – [Kern]

- Tag und korrigierender Polier; Änderung („Pause 12:00–12:30 ergänzt“) mit Grund.
- „Der Tag jetzt“: Zeiten und Stunden.
- [Widersprechen] → Pflichttext „Was stimmt nicht?“ → [Widerspruch senden] (→ `PC-43`, die Bauleitung entscheidet) / [Stimmt so].
- Danach: „Du hast bestätigt.“ bzw. „Du hast widersprochen. Die Bauleitung entscheidet.“
- „Antwortest du nicht, erinnert dich die App. Danach entscheidet der Polier mit dem Vermerk ‚ohne Rückmeldung‘.
  Widersprechen kannst du auch später noch.“
- Nachgetragene Zeiten (`P-09`) laufen **nicht** hierüber, sondern über `MA-06` (prüfen und senden).

## Tab „Einteilung“

### `MA-09` Meine Einteilung (PDF 18) – [Kern]

Karten „Heute“ und „Morgen“: Baustelle, „Melden bei Polier …“, „Bauleiter …“. Link [Ganze Woche und Kalender] → `MA-10`.
Quelle: Disposition (`PC-70`).

### `MA-10` Woche (PDF 19) – [Kern]

- KW, Zeitraum, [← Vorwoche] [Nächste Woche →].
- Je Tag: Baustelle und Status (z. B. „8,6 h · beim Polier“, „geplant“, „–“).
- „Feiertage gelten für Bayern. Urlaub und Betriebsurlaub stehen hier, sobald sie genehmigt sind.“
- Einstieg auch `MA-20 → Kalender` [Doppelt].

## Tab „Konto“

### `MA-11` Mein Arbeitszeitkonto (PDF 20) – [Kern]

- „Stand nach deinen gesendeten Tagen“ (z. B. 53,2 h), „davon von der Bauleitung freigegeben“.
- „Letzte Tage“: Datum, Stunden, Soll, Status (beim Polier / freigegeben), Differenz.
- Regeltext: über 150 h wird ausbezahlt; Frei vom Konto im Sommer erst ab 100 h, im Winter (Dez–März) bis 50 h;
  verbindlich rechnet die Lohnbuchhaltung.
- Azubis: kein Konto. Angestellte: Mehrstundenkonto (siehe `B-09`).

## Tab „Anträge“

### `MA-12` Anträge (PDF 21) – [Kern]

- Karte: Urlaub des Jahres („noch 5 Tage“), Konto.
- Schaltflächen: [Frei nehmen] → `MA-13`, [Krank melden] → `MA-14`, [Arbeitsbefreiung] → `MA-15`, [Betriebsurlaub] → `MA-16`.
- „Meine Anträge“: Art, Zeitraum, Tage, Status („wartet auf Oberbauleitung“, „genehmigt“), ggf. [Nachweis fehlt: nachreichen] → `MA-17`; Krankmeldung → `MA-18`.

### `MA-13` Frei nehmen (PDF 22) – [Kern]

- Umschalter: Urlaub / Vom Konto. Von–Bis.
- Berechnung: „5 Urlaubstage · danach noch 0 Tage frei. Wochenenden und Feiertage zählen nicht.“
- Weg: „Geht zuerst an die Oberbauleitung, danach an die Geschäftsleitung.“ (Frei vom Konto: nur Oberbauleitung)
- [Antrag senden] → `MA-12`. Server prüft Kontogrenzen.

### `MA-14` Krank melden (PDF 23) – [Kern]

- Umschalter: Ich / Mein Kind (Kinderkrankentage; Kinder unter 12 aus `PC-20`).
- Seit – Voraussichtlich bis.
- Info: Krankschreibung ab dem 4. Tag; Daten später eintragen, Lohnbuchhaltung ruft sie bei der Krankenkasse ab.
- „Polier und Bauleiter sehen nur ‚abwesend bis …‘. Einen Grund erfährt niemand.“
- [Krankmeldung senden] → direkt an die Lohnbuchhaltung (`PC-24`).

### `MA-15` Arbeitsbefreiung (PDF 24) – [Kern]

- „Bezahlte Freistellung laut Tarifvertrag (Sozialtag)“.
- Anlass wählen (mit Anspruch): Eigene Hochzeit/Verpartnerung (1) · Geburt eines Kindes (1) · Todesfall (2) ·
  Schwere Erkrankung im Haushalt (1) · Umzug (2) · Arztbesuch (nach Bedarf, stundenweise) · Behörde oder Gericht (1).
- [Antrag senden]; „Wird als Sozialtag (Kürzel S) an die Lohnbuchhaltung übergeben.“
- Weiter in `MA-17` (Nachweis).

### `MA-16` Betriebsurlaub (PDF 25) – [Kern]

- Zeitraum und Urlaubstage („noch nicht verbindlich“ bis `PC-25` festlegt), Resturlaub, Konto.
- Falls Urlaub nicht reicht: Vorschlag des Betriebs (Stunden vom Konto, Winter mind. 50 h bleiben) –
  [Zustimmen: vom Konto] / [Nicht zustimmen].
- „Deine Wahl: Heiligabend und Silvester“: je Tag [Unbezahlt frei] / [Vom Konto].
- [Auswahl speichern]; ohne Auswahl bleibt es bei „unbezahlt frei“.
- Einstieg auch `MA-20 → Betriebsurlaub` [Doppelt].

### `MA-17` Nachweis nachreichen (PDF 31) – [Kern]

- Antrag (z. B. Umzug, 1 Tag), „Genehmigt unter Vorbehalt: Oberbauleitung und Büro“, Frist, Nachfrist, Stand.
- Hinweis „Nachfrist läuft: Ein Nachweis fehlt noch. Nötig: …“.
- [Nachweis fotografieren] → [Nachweis senden]. „Den Nachweis sieht nur das Büro. Oberbauleitung und Bauleiter sehen nur Anlass und Tage.“
- Falls kein Nachweis: Ersatz wählen [Als Urlaubstag (noch x frei)] / [Unbezahlt frei]; ohne Wahl vorläufig unbezahlt.
- Erinnerung, bis hochgeladen. Datei in der getrennten Dateiablage.

### `MA-18` Meine Krankmeldung (PDF 32) – [Kern]

- „Krankgeschrieben 16.10.–16.10. · Bitte antworten bis …“
- „Wie geht es weiter?“: Ich komme wie geplant wieder (Datum) · Krankschreibung wurde verlängert · Ich bin früher gesund.
- [Antwort senden]; ohne Antwort bekommen Polier und Bauleiter „keine Rückmeldung“.

## Tab „Mehr“

### `MA-20` Mehr (PDF 30) – [Kern]

| Gruppe | Eintrag | Ziel | Marke |
|---|---|---|---|
| Auf der Baustelle | Kalender | `MA-10` | [Doppelt] |
| | Stempeln vergessen melden | `MA-04` | [Doppelt] |
| | Ausweis eines Kollegen eintragen | `MA-23` | [Später]; in der Demo für jeden – [Klären] |
| Für mich | Mitteilungen (Zähler „2 neu“) | `MA-19` | [Kern] |
| | Betriebsurlaub | `MA-16` | [Doppelt] |
| | Arbeitsbefreiung beantragen | `MA-15` | [Doppelt] |
| Hilfe | Hilfe · Häufige Fragen · Einführung ansehen · Datenschutz | `Z-07`, `Z-08`, `Z-04`, `Z-03` | [Kern] |
| Sicherheit | Passwort ändern | `MA-22` | [Kern] |
| | Meine Geräte | `MA-21` | [Kern] |
| | [Auf diesem Handy abmelden] (mit Rückfrage) | → `Z-01` | [Kern], in TempoVibe vorhanden |
| | *App sperren* | `Z-05` | nur Tempo, ergänzen |
| Nur in der Demo | Standortvergleich passt/weicht ab, [Andere Person wählen] | – | [Demo] |

Sprache: über den Globus im Kopf, an der Person gespeichert – kein eigener Eintrag nötig.

### `MA-19` Mitteilungen (PDF 26) – [Kern]

- Liste mit Punkt für ungelesen: Titel, Text, Zeit, „neu“. Beispiele: Resturlaub, Nachweis fehlt noch, Pause nicht vergessen (ab 6 h 30 Min. Pflicht).
- „Mitteilungen kommen auch als Nachricht aufs Handy. Der Text darin verrät nichts Persönliches; Einzelheiten stehen nur hier in der App.“
- Antippen markiert als gelesen und öffnet den Vorgang (z. B. Tag prüfen, Anträge).

### `MA-21` Meine Geräte (PDF 27) – [Kern]

- „Dieses Handy“ (Modell, angemeldet seit) und weitere Geräte (zuletzt benutzt) mit [Dieses Gerät abmelden].
- Hinweis: Handy verloren → hier abmelden; ohne App-Zugang hilft die Lohnbuchhaltung.
- Link „Demo: so sieht ein abgemeldetes Handy aus“ [Demo].
- Hinweis: Laut Schema ist nur **ein** aktives Gerät je Person erlaubt; die Liste zeigt also höchstens ein aktives und ältere abgemeldete.

### `MA-22` Passwort ändern (PDF 28 zeigt noch „PIN ändern“) – [Kern]

- Schritt 1: „Dein bisheriges Passwort“ → [Weiter] („Das Passwort stimmt nicht.“); Hinweis: Passwort vergessen → neuer Brief.
- Schritt 2: neues Passwort zweimal (Regeln wie `Z-02`, nicht das bisherige und nicht die Personalnummer).
- Fertig: „Dieses Handy bleibt angemeldet. Das neue Passwort brauchst du auf einem neuen Handy oder nach dem Abmelden.“
- Tempo: danach den Offline-Tresor mit dem neuen Passwort neu anlegen.

### `MA-23` Ausweis eintragen (PDF 29) – [Später]

- „Lass dir den Ausweis im Original zeigen. Trag nur die Daten unten ein. Kein Foto, keine Kopie, keine Ausweisnummer.“
- 1. Person wählen: NU-Personen, die heute auf der Baustelle eingeteilt sind (Status z. B. „läuft bald ab“).
- 2. Art (Personalausweis · Reisepass · Aufenthaltstitel), gültig bis, Staatsangehörigkeit („nur damit die Verwaltung weiß,
  welche Unterlagen nötig sind“), Häkchen „Ich habe den Ausweis im Original gesehen. Das Foto passt zur Person.“
- [Ausweis gesehen – speichern] (gesperrt bei abgelaufenem Ausweis) → „gesehen am … von …; die Daten sieht ab jetzt nur die Verwaltung“; [Weitere Person].
- „Gut zu wissen“: kein Foto, auch nicht mit dem eigenen Handy; ohne Ausweis nicht eintragen, Polier/Verwaltung informieren.
- Ergebnis sichtbar in `NU-03` und `PC-80`. Einstieg: Mitarbeiter „Mehr → Ausweis eines Kollegen eintragen“, Polier „Mehr → Ausweis eintragen“.
