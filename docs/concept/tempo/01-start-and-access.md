# 1 Start und Zugang

PDF-Abschnitt „Handy: Start und Zugang“ (Nr. 1–8), abgeglichen mit TempoVibe 4e7da8a (`screens/Anmeldung.tsx`,
`screens/Zugang.tsx`, `domain/zugang.ts`) und den Entscheidungen aus `CLAUDE.md` und `docs/pwa/authentication.md`.
Für alle Rollen gleich. **Das PDF zeigt hier einen veralteten Stand** (E-Mail-Einladung, PIN); beschrieben ist der Code.

## Startscreen der Demo (PDF 1) – [Demo]

„Als wer möchtest du die App ansehen?“ listet sechs erfundene Personen (Facharbeiter, Vorarbeiter, Azubi unter 18,
Polier, Bauleiter, NU-Person). Ein gemerktes Handy springt direkt auf die Startseite der Rolle. Darunter „Weitere Bereiche“:

| Element (TempoVibe aktuell) | Ziel | in Tempo |
|---|---|---|
| Person antippen | Startseite der Rolle | ersetzt durch `Z-01` |
| [Am PC anmelden (Büro, Leitung, Einkauf, Admin)] | `PC-01` | entfällt; der PC hat eine eigene Startseite |
| [Erste Anmeldung mit Brief] | `Z-02` | Link auf `Z-01` |
| [Anmelden mit Passwort] | `Z-01` | ist `Z-01` |
| Einführung · Hilfe · Häufige Fragen · Datenschutz | `Z-04`, `Z-07`, `Z-08`, `Z-03` | bleiben als Links auf `Z-01` |
| „So funktioniert die Demo“, Demo-Passwort, [Demo zurücksetzen] | – | [Demo] |

Was davon bleibt: Hilfe, FAQ, Datenschutz und Einführung müssen ohne Konto lesbar sein und stehen auf der Anmeldeseite.

## `Z-01` Anmelden – [Kern]

TempoVibe `/sperre` (Name im Code historisch), in Tempo `/` – schon gebaut (`pwa/src/auth`).

- „Nur nötig auf einem neuen Handy oder nachdem du dich abgemeldet hast. Danach bleibt dieses Handy angemeldet.“
- Felder: Benutzername (= Personalnummer), Passwort mit [Anzeigen].
- Meldungen: Zugang gesperrt („bitte in der Lohnbuchhaltung melden“) · „Du hast einen Brief mit Einmal-Passwort, tippe auf
  ‚Erste Anmeldung mit Brief‘“ · „Benutzername oder Passwort stimmt nicht. Noch n Versuche.“ · nach 5 Fehlern 15 Minuten gesperrt.
- [Passwort vergessen?] → Hinweis: bei der Lohnbuchhaltung oder dem Polier melden, neuer Brief per Post, altes Passwort gilt dann nicht mehr.
- [Erste Anmeldung mit Brief] → `Z-02`.
- Tempo zusätzlich: Sprache wählbar; offline über den Tresor, wenn das Handy schon einmal angemeldet war.

Klickpfade:
- Erstes Mal: `Z-01 → [Erste Anmeldung mit Brief] → Z-02 (6 Schritte) → Z-04 Einführung oder Startseite der Rolle`
- Neues Handy: `Z-01 → Benutzername + Passwort → Startseite` (das alte Gerät wird abgemeldet: ein aktives Gerät je Person)

## `Z-02` Registrierung mit Brief (PDF 2, veraltet) – [Kern]

Das PDF zeigt noch „Einladung per E-Mail“ mit Link (7 Tage) und QR-Code. **[Entfällt].** TempoVibe hat:

**Vorschritt „Brief mit Einmal-Passwort“** (nur Demo-Erklärung): „Den Brief schickt dir die Lohnbuchhaltung per Post.“
Musterbrief für eigenen Mitarbeiter / NU-Person: Benutzername (Personalnummer), Einmal-Passwort `XXXX-XXXX`, gültig 14 Tage
und nur für die erste Anmeldung, drei Schritte, Hinweis den Brief zu vernichten. Den echten Brief druckt die Lohnbuchhaltung (`PC-20`).

**Sechs Schritte** („Schritt n von 6“):

| Schritt | Inhalt | Regeln |
|---|---|---|
| 1 Erste Anmeldung | Benutzername, Einmal-Passwort aus dem Brief, [Anmelden] | gesperrt → Meldung; abgelaufen → „Lohnbuchhaltung schickt neuen Brief“; 5 Fehler → 15 Min.; „Brief verloren? Der alte gilt dann nicht mehr.“ |
| 2 Eigenes Passwort | „Lege jetzt dein eigenes Passwort fest“, Passwort zweimal | mind. 8 Zeichen, mind. 1 Buchstabe und 1 Ziffer, nicht Einmal-Passwort oder Personalnummer; ohne geht es nicht weiter |
| 3 Datenschutz | Kurzfassung (Arbeitszeiten, Standort nur beim Tippen, Krankmeldung ohne Diagnose; NU: Stunden zur Rechnungsprüfung), Link „ganz lesen“ (`Z-03`), Häkchen „gelesen“ | Pflicht; in Tempo als Bestätigung des Rechtstexts speichern |
| 4 Ausweis | NU-Person: Ausweis beim ersten Arbeitstag zeigen (nur ansehen, keine Kopie). Eigener Mitarbeiter: „nichts zu tun“ | – |
| 5 Standort | Erklärung, [Standort erlauben] / [Nicht erlauben] | ohne Erlaubnis Baustelle von Hand wählen, Polier sieht das |
| 6 Fertig | „Dieses Handy bleibt angemeldet.“ | [Einführung ansehen] → `Z-04` · [Gleich loslegen] → Startseite |

## `Z-03` Datenschutzhinweise (PDF 5) – [Kern]

- Kennzeichnung oben: „Entwurf · Fassung 0.1 · noch nicht rechtlich freigegeben“ → in Tempo versioniert aus der Datenbank
  (`rechtstext`), Bestätigung in `bestaetigung`.
- Aufklappbare Abschnitte 1–9 (Verantwortlich, Daten/Zweck/Grundlage, Standort, Privates Handy, Empfänger,
  Speicherdauer, Rechte, Pflicht zur Angabe, Automatische Entscheidungen) + Abschnitt für NU-Personen; [Alle öffnen].
- Text nur nach Freigabe durch Geschäftsleitung oder Datenschutzbeauftragten ändern.

Einstieg: `Z-01`, `Z-02` Schritt 3, `MA-20 Mehr → Datenschutz`, `Z-07 Hilfe`.

## `Z-04` Einführung (PDF 6) – [Kern]

- Ohne Anmeldung Umschalter Mitarbeiter / NU-Person; angemeldet nach Rolle.
- „Schritt n von m“, Balken, [Überspringen] bzw. [Zurück], [Weiter], am Ende [Los geht's] → Startseite; „Mehr dazu in der Hilfe“.
- Mitarbeiter (10): Willkommen · Anmelden · Arbeitsbeginn und Arbeitsende tippen · Pause und Baustellenwechsel · Dein Standort ·
  Tag prüfen und absenden · Dein Polier prüft · Kalender und Arbeitszeitkonto · Urlaub und Krank · Hilfe und Sprache.
- NU-Person (5): Willkommen · Start, Pause und Arbeitsende tippen · Tag an den Polier senden · Nachweise · Mindestlohn unterschreiben.
- Wird als gesehen gespeichert (`introGesehen`); wieder erreichbar über „Mehr → Einführung ansehen“.

## `Z-05` App gesperrt – [Kern], nur Tempo

PDF 7 zeigt die alte PIN-Sperre („Hallo …“, Ziffernblock, „PIN vergessen?“). **[Entfällt]** – auch in TempoVibe gibt es sie
nicht mehr; dort bleibt das Handy angemeldet, bis man sich abmeldet.

Tempo ergänzt (`authentication.md`): Wer „App sperren“ wählt, entsperrt mit dem **Passwort**, auch offline über den Tresor
(PBKDF2 + AES-GCM), höchstens 14 Tage ohne Serverkontakt. Der Ziffernblock wird nur noch in `P-08` gebraucht.

## `Z-06` Dieses Handy ist abgemeldet (PDF 8) – [Kern]

- Symbol, Titel, „von dir oder von der Lohnbuchhaltung abgemeldet; von hier kann nichts mehr gesendet werden“.
- „Was jetzt?“: nicht gesendete Zeiten trägt der Polier nach (`P-09`); neues Handy → dort mit Benutzername und Passwort anmelden,
  Passwort vergessen → neuer Brief.
- [Neu anmelden] → `Z-01`.
- Tempo: beim nächsten Serverkontakt löscht die App Konto, Tresor und Ausgang auf dem Handy.

Auslöser: `MA-21 → [Dieses Gerät abmelden]` (vom anderen Gerät), `MA-20 → [Auf diesem Handy abmelden]`,
`PC-20 → [Zugang sperren]`, Admin `PC-03`. Ein gesperrter Zugang führt auf jeder Seite hierher.

## `Z-07` Hilfe (PDF 3) – [Kern]

- Zurück, Suchfeld („z. B. PIN, Pause, Urlaub“), Links FAQ, Einführung, Datenschutz.
- Themenliste (je ein aufklappbarer Hilfetext aus `texte/*.json`, in TempoVibe schon an das Brief-Verfahren angepasst):
  Anmeldung/neues Handy · Arbeitszeit erfassen · Baustelle wählen/Meine Einteilung · Standort passt nicht ·
  Tag prüfen und absenden · Zuschläge · Korrektur vom Polier · Kalender · Arbeitszeitkonto ·
  Urlaub und Frei vom Konto · Betriebsurlaub · Krank melden (auch Kind) · Arbeitsbefreiung · Nachweis nachreichen ·
  Benachrichtigungen und Pausenhinweise · Kein Smartphone · Ausweis einer NU-Person eintragen ·
  Mindestlohn unterschreiben (NU) · Sprache ändern · Datenschutz · Hilfe und Fragen.
- Eine „Nachricht an die Verwaltung“ gibt es hier **nicht** (anders als in `porting-status.md` notiert).

Einstieg: „?“ im Kopf jeder Seite, `Z-01`, alle „Mehr“-Menüs.

## `Z-08` Häufige Fragen (PDF 4) – [Kern]

Zehn Fragen (Stempeln vergessen, Baustelle/Standort, „Sieht die Firma, wo ich bin?“, kein Netz, Polier hat Tag
geändert, Krankmeldung, Urlaub/Resturlaub, Arbeitszeitkonto, Passwort/neues Handy, Sprache/Hilfe), Links „Zur Hilfe“,
„Einführung ansehen“. Antworten aus `texte/*.json`, übersetzt.
