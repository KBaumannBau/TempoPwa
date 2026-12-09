# Prozessketten über beide Teile

Die Bildschirme ergeben erst zusammen einen Ablauf. Hier stehen die Ketten, in denen ein Vorgang vom Handy
ins Backoffice wandert (oder zurück). Kennungen der Bildschirme siehe [README](README.md#bildschirm-kennungen).

## 1. Stunden: vom Stempeln bis ZEITERF.DAT

```mermaid
flowchart LR
  A[MA-01 Heute<br/>stempeln] --> B[MA-05/06<br/>Tag abschließen]
  B -->|senden| C{Wer ist es?}
  C -->|Mitarbeiter, NU-Person| D[P-02 Freigabe Polier<br/>oder PC-31]
  C -->|Polier| E[B-02 Freigabe Bauleiter<br/>oder PC-41]
  C -->|Bauleiter| F[PC-50 Tage der Bauleiter<br/>Oberbauleitung]
  D -->|freigegeben| E
  D -->|korrigiert| K[MA-08 Korrektur<br/>bestätigen/widersprechen]
  K -->|Widerspruch| W[PC-43 Widersprüche<br/>Bauleiter]
  E -->|zurück an Polier| D
  E -->|freigegeben| G[PC-10 Stunden<br/>Lohnbuchhaltung übernimmt]
  F --> G
  G --> H[Export ZEITERF.DAT<br/>2. Export im Monat = Nachtrag]
  G --> N[PC-11 Nachtstunden<br/>Mail an Lohnabrechnung]
```

| Schritt | Wer | Handy | PC | Regel |
|---|---|---|---|---|
| Stempeln | Mitarbeiter | `MA-01`, `MA-02`, `MA-03` | – | Standort nur beim Tippen verglichen, nicht gespeichert. Angestellte ohne Ortung. Offline mit Warteschlange. |
| Tag abschließen | Mitarbeiter | `MA-05` Zuschläge → `MA-06` Prüfen und senden | – | zwei Schritte; keine Fahrt/Verpflegung/Wegezeit |
| Status verfolgen | Mitarbeiter | `MA-07` Gesendet | – | Stufen: gesendet → Polier → Bauleitung → Lohnbuchhaltung |
| 1. Freigabe | Polier | `P-02`, `P-03`, `P-04` | `PC-31` | nie den eigenen Tag; bei Baustellenwechsel jeder Polier für seine Baustelle; Zuschläge bestätigen/kürzen/streichen |
| Korrektur | Polier → Mitarbeiter | `P-04` → `MA-08` | `PC-31` | Grund Pflicht; Original bleibt; Freigabe erst nach Antwort oder „ohne Rückmeldung entscheiden“ |
| 2. Freigabe | Bauleiter | `B-02`, `B-03`, `B-04` | `PC-41` | Tage der Poliere gibt die Bauleitung frei; „Zurück an Polier“ mit Grund |
| Bauleiter-Tag | Oberbauleitung | – | `PC-50` | Bauleiter senden ihren Tag an die Oberbauleitung |
| Widerspruch | Bauleiter | – | `PC-43` | gilt die ursprüngliche Zeit, entsteht eine neue Korrektur |
| Übernahme | Lohnbuchhaltung | – | `PC-10` | einzeln oder „Alle ohne Hinweis übernehmen“; „Zu klären“-Zeilen bewusst einzeln |
| Export | Lohnbuchhaltung | – | `PC-10` | 55 Zeichen je Zeile, CRLF, Windows-1252; offene Tage kommen als Nachtrag |
| Nachtstunden | Lohnbuchhaltung | – | `PC-11` | 20–05 Uhr, Pausen abgezogen; Mail erst nach Monatsabschluss „versendet“ |

Zusätzliche Regeln aus dem TempoVibe-Store:
- **Baustellenwechsel:** Der Tag geht erst weiter, wenn **alle** zuständigen Poliere (bzw. Bauleiter) freigegeben haben; jeder gibt nur seine Baustelle frei.
- **Sperren:** Polier gibt nicht frei, solange eine Korrektur unbeantwortet ist (außer „ohne Rückmeldung entschieden“); Bauleiter gibt nicht frei,
  solange ein Widerspruch offen ist.
- **Pause zu kurz** (ab 6 h 30 Min., ab 9 h 45 Min.): Der Polier muss beim Freigeben begründen; der Bauleiter sieht die Begründung.
- **Änderung nach der Übernahme:** Ein schon übernommener/exportierter Tag, der sich ändert, verliert die Übernahme, geht zurück zum Polier,
  und die Lohnbuchhaltung sieht „nach der Übernahme geändert“.
- **Zuschläge:** nur gewerbliche Mitarbeiter (nicht Poliere); offene Zuschläge gelten mit der Polier-Freigabe als bestätigt.

## 2. Stempeln vergessen

```mermaid
flowchart LR
  A[MA-04 Stempeln vergessen<br/>Beginn/Ende/Pause] -->|Vorschlag| B{Wer ist Prüfer?}
  B -->|Mitarbeiter| C[P-05 Vorschläge Polier]
  B -->|Polier selbst, Baustelle ohne Polier| D[B-06 Vorschläge Bauleiter]
  C -->|übernehmen| E[Zeit zählt als Korrektur]
  D -->|übernehmen| E
  E --> F[Mitarbeiter prüft und sendet den Tag selbst<br/>falls noch nicht gesendet]
  E --> G[Tag schon weitergegeben:<br/>zurück zum Polier, Freigaben neu]
```

Die eigene Meldung bearbeitet nie man selbst; eine Meldung eines Poliers landet deshalb beim Bauleiter (`B-06`).

## 3. Mitarbeiter ohne Handy (PIN)

`P-01 Heute → [Stunden für … erfassen] → P-07 Stunden ohne Handy → [Weiter: … bestätigt] → P-08 PIN-Eingabe`
(der Mitarbeiter tippt seine PIN auf dem Handy des Poliers) → die Polier-Stufe gilt als erledigt, der Tag liegt beim **Bauleiter**
zur Freigabe (wer erfasst, gibt nicht frei).
Ohne PIN: `[Abbrechen, später bestätigen]` → Tag bleibt offen bis zur Bestätigung.

PIN vergeben/zurücksetzen: Backoffice `PC-20 Mitarbeiter-Stammdaten → [PIN zurücksetzen]`.

## 4. Zeiten nachtragen (Handy verloren)

`P-09 Zeiten nachtragen` (Grund Pflicht) → Mitteilung „Zeiten nachgetragen“ → Mitarbeiter prüft den Tag in `MA-06`
(Hinweis „Dein Polier hat diese Zeiten nachgetragen“) und **sendet ihn selbst** – oder bestätigt mit PIN am Handy des Poliers →
der nachtragende Polier gilt als freigegeben → Freigabe durch den Bauleiter (wer nachträgt, gibt nicht frei).
Vorher meist: `PC-20 → [Zugang sperren]` bzw. Gerät abmelden (`MA-21` oder Lohnbuchhaltung), Mitarbeiter sieht `Z-06`.

## 5. Helfer und Nachunternehmer ohne App

```mermaid
flowchart LR
  A[PC-70 Disposition<br/>NU-Personen einteilen] --> B[P-10 / PC-33<br/>Polier schreibt Stunden]
  B --> C[B-05 / PC-42<br/>Bauleiter zeichnet gegen]
  C -->|eigene Helfer| D[PC-10 Lohnbuchhaltung]
  C -->|NU-Personen| E[PC-81 Auswertung Helfer und NU<br/>Rechnungsprüfung Einkauf]
```

Warnungen (A1-Bescheinigung abgelaufen, Firma mit ungültigen Unterlagen) erscheinen auf jeder Station:
Disposition, Polier, Bauleiter, Einkauf.

## 6. Urlaub und Frei vom Konto

```mermaid
flowchart LR
  A[MA-13 Frei nehmen<br/>Urlaub / vom Konto] --> B[PC-50 Oberbauleitung<br/>Anträge entscheiden]
  B -->|Frei vom Konto| E[endgültig]
  B -->|Urlaub| C[PC-90 Geschäftsleitung<br/>2. Stufe]
  C --> D[PC-24 Abwesenheiten<br/>Disposition, Einteilung, Kalender]
  X[B-07 / PC-44 Bauleiter<br/>nur zur Info] -.-> B
```

Eigene Anträge der Oberbauleitung gehen direkt an die Geschäftsleitung. Ablehnen (OBL wie GL) nur mit Grund; der Mitarbeiter bekommt
eine Mitteilung mit Grund, bei Ablehnung durch die GL auch die Oberbauleitung.

**Achtung:** `demo-app.md` (Kette 2) und der Text in `PC-24` nennen noch „Bauleiter genehmigt“ – der Code entscheidet über die Oberbauleitung.

## 7. Arbeitsbefreiung mit Nachweis

`MA-15 Arbeitsbefreiung` (Anlass) → `PC-50` Oberbauleitung genehmigt **unter Vorbehalt** → Mitteilung
„Nachweis fehlt“ (`MA-19`) → `MA-17 Nachweis nachreichen` (Foto) → `PC-24 Abwesenheiten → [Nachweis gesehen]`.
Ohne Nachweis: Mitarbeiter wählt Ersatz (Urlaubstag oder unbezahlt); ohne Wahl vorläufig unbezahlt.
Büro kann erinnern (`PC-24 → [Erinnern]`). Export als Sozialtag (Kürzel S).

## 8. Krankmeldung

`MA-14 Krank melden` (ich / mein Kind) → direkt an die Lohnbuchhaltung (`PC-24`). Polier und Bauleiter sehen
nur „abwesend bis …“ (`P-12 Kolonne`, Disposition). Keine Diagnose.
Rückfrage am letzten Tag: `MA-18 Meine Krankmeldung` (komme wieder / verlängert / früher gesund);
ohne Antwort bekommen Polier und Bauleiter den Hinweis „keine Rückmeldung“.
Ab dem 4. Tag Krankschreibung; Abruf bei der Krankenkasse durch die Lohnbuchhaltung **[Klären]** (in der Demo nicht gebaut).

## 9. Betriebsurlaub

`PC-25 Betriebsurlaub festlegen` (Zeitraum, Prüfung je Mitarbeiter) → `[Für alle verbindlich festlegen]` →
Mitarbeiter: `MA-16 Betriebsurlaub` → Zustimmung zum Kontoabzug, Wahl für 24.12./31.12. → Status zurück in `PC-25`
(„Zustimmung offen“, „Klärung nötig“).

## 10. Onboarding und Geräte

```mermaid
flowchart LR
  A[PC-20 Lohnbuchhaltung<br/>Mitarbeiter anlegen,<br/>Personalnummer = Benutzername] --> B[Registrierungsbrief drucken<br/>Einmal-Passwort XXXX-XXXX, 14 Tage]
  B --> C[Z-02 Registrierung, nur online<br/>1 Erste Anmeldung · 2 eigenes Passwort ·<br/>3 Datenschutz · 4 Ausweis · 5 Standort · 6 Fertig]
  C --> F[Z-04 Einführung<br/>oder gleich loslegen]
  F --> G[Startseite je Rolle<br/>Handy bleibt angemeldet]
  G -.-> H[MA-21 Meine Geräte / Auf diesem Handy abmelden]
  H -.-> I[Z-06 Handy abgemeldet → Z-01 Anmelden]
```

- **Passwort vergessen** (Handy): kein Selbstdienst; Lohnbuchhaltung erstellt einen neuen Brief ([Passwort zurücksetzen (neuer Brief)]), der alte gilt nicht mehr.
- **Neues Handy:** `Z-01` mit Benutzername und eigenem Passwort; nur ein aktives Gerät je Person.
- **PC-Benutzer:** Administrator legt an (`PC-03`) → E-Mail-Einladung, Link 7 Tage; Passwort vergessen per E-Mail-Link (30 Min.).
- **NU-Person:** laut `Z-02` ebenfalls Brief; `PC-80` spricht noch von einem Code über den Polier **[Klären]**.

## 11. Nachunternehmer-Unterlagen

`PC-80 Nachunternehmer` (Firma, Pflicht-Unterlagen, Personen, Stundensätze) ↔ NU-Person in `NU-03 Nachweise`
(Mindestlohnerklärung monatlich unterschreiben, A1 fotografieren, Ausweisstatus) ↔ Polier/Mitarbeiter
`MA-23 Ausweis eintragen` (nur sehen, keine Kopie) → Warnungen in Disposition, Freigabe, Gegenzeichnen,
Rechnungsprüfung (`PC-81`).

## 12. Disposition

`PC-70 Disposition` (bedienen nur Oberbauleitung und Bauleiter) → `[Änderungen senden]` → Mitteilung an Betroffene mit App →
`MA-09 Meine Einteilung` / `NU-01 Heute`. Ohne Smartphone informiert der Polier.
Rückweg: Polier schreibt eine Nachricht (`PC-32 Einteilung → Nachricht an die Verwaltung`, nur am PC) oder eine NU-Person meldet
„falsche Baustelle“ (`NU-01`) → erscheint oben in der Disposition, [✓ Erledigt].
