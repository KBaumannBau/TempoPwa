# 6 Nachunternehmer

Gepflegt vom Einkauf; ändern dürfen Einkauf und GL, Lohn und Oberbauleitung sehen die Seite ohne Stundensätze (TempoVibe `pc/Nu.tsx`).
Marke **[Später]** (Reihenfolge laut `CLAUDE.md`: Zugang → Stunden → Anträge → Disposition → NU → Kosten).
Gegenstück auf dem Handy: [NU-Person](../tempo/05-subcontractor.md), `MA-23 Ausweis eintragen`, Polier `P-10`, Bauleiter `B-05`.

## `PC-80` Nachunternehmer (PDF 77) – [Später]

Kopf: „Firmen, Personen und Unterlagen · pflegt der Einkauf“; [Firma anlegen].
Hinweis: „Stundensätze der Nachunternehmer sehen und ändern nur Einkauf und Geschäftsleitung. Kein Änderungsprotokoll und kein Export der Beträge.“
(Offener Punkt im Schema: Verschlüsselung der NU-Stundensätze.)

**Liste links:** Firma, Anzahl Personen, Warnung („1 Unterlagen ungültig“).

**Rechts, gewählte Firma:**

| Karte | Inhalt | Aktionen |
|---|---|---|
| Firma | Ansprechpartner, E-Mail, Anschrift, Telefon; „Zugang für die Firma: aktiv. Der Ansprechpartner kann nur Unterlagen hochladen, Stunden sieht er nicht.“ | – |
| Unterlagen der Firma („Alle Pflicht · Stand …“) | Gewerbeanmeldung/Handwerkskarte · Betriebshaftpflicht · Freistellungsbescheinigung § 48b EStG · Unbedenklichkeit SOKA-BAU · Unbedenklichkeit BG BAU · Unbedenklichkeit Krankenkassen · Mindestlohnerklärung der Firma (MiLoG/AEntG); je Status (gültig / abgelaufen / hochgeladen, prüfen), gültig bis | [Hochladen] · [Erinnerung an Firma senden] · [Prüfen und freigeben] |
| Personen der Firma | „Personen mit App stempeln selbst, der Polier gibt frei. Für Personen ohne App schreibt der Polier die Stunden, der Bauleiter zeichnet gegen.“ Tabelle: Name (+ Firmen-Warnung), Tätigkeit, Stundensatz (€/h, Eingabe), App-Zugang („ohne App“ + [Einladen]), Ausweis / A1 (Art, gültig bis, gesehen von/am, A1 gültig bis, Marke „abgelaufen“, [Ausweis eintragen]), Mindestlohn Monat (unterschrieben / fehlt, Erinnerungen) | Formular unten: Vorname, Nachname, Tätigkeit, Stundensatz, [+ Person anlegen] |

**Neu im Konzept, [Klären]:**
- Ein **Zugang für den Ansprechpartner der Firma** (nur Unterlagen hochladen) ist ein dritter Softwareteil oder eine eigene Rolle –
  im PDF gibt es dafür keinen Bildschirm.
- [Einladen] einer NU-Person: TempoVibe meldet „Der Code geht an den Polier der Baustelle“, die Registrierung (`Z-02`) zeigt aber
  einen Brief. Vorschlag: Brief wie bei eigenen Mitarbeitern; Benutzername für NU-Personen festlegen.
- Zugang der Firma: [Einladung senden] an die E-Mail der Firma (Demo-Meldung) – ein eigener Bildschirm für den Ansprechpartner fehlt.

## `PC-81` Auswertung Helfer und Nachunternehmer (PDF 80) – [Später]

„zur Prüfung der Rechnungen“; rechts oben Status „Rechnung noch nicht geprüft“.

1. Filter: Firma, Monat, Baustelle.
2. **Rote Karte „Achtung vor der Zahlung: Pflicht-Unterlagen der Firma“** (Marke „mit Steuerberater bestätigen“): Liste ungültiger
   Unterlagen; „Ob und wie viel einbehalten wird, entscheidet die Buchhaltung mit dem Steuerberater; diese Seite rechnet das nicht.“
   ☐ „Ich habe den Hinweis gelesen …“ (Pflicht vor dem Prüfen).
3. Kacheln: Freigegebene Stunden · Personen · Betrag netto (Stunden × Stundensatz; Einsatztage, Einträge) · Nachgetragen (nicht eingeteilt).
4. **Abgleich mit der Rechnung:** Stunden laut Rechnung, Betrag netto laut Rechnung, Rechnungsnummer (optional);
   [Als geprüft markieren] (erst nach Haken).
5. Stunden je Baustelle · Stunden je Person.
6. **Einzelnachweis:** Datum, Person, Kst., von–bis, Pause, Stunden, Herkunft der Stunden (App / Polier / nachgetragen).
7. Fußtext: nur freigegebene Tage; NU-Stunden gehen nicht an die Lohnbuchhaltung; eigene Helfer ohne App schon.

Klickpfad Rechnungsprüfung: `PC-81 → Firma + Monat → Hinweis lesen ☐ → Rechnungswerte eintragen → [Als geprüft markieren]`.
