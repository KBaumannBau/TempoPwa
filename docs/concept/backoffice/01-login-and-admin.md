# 1 Anmeldung, Rahmen, Administrator

## `PC-01` Anmelden (PDF 66) – [Kern]

Startscreen des Backoffice.

**Linke Spalte (dunkel):** Logo, „Stundenerfassung“, „Anmeldung am PC für Büro, Bauleiter, Polier, Oberbauleitung,
Einkauf, Geschäftsleitung und Administrator“, „Nach der Anmeldung öffnet sich die Seite deiner Rolle.“, Liste der
Rollen. Fußnote: Gewerbliche Mitarbeiter melden sich nicht hier an, sondern in der App auf dem Handy.

**Rechts, Karte „Anmelden“:**

| Element | Verhalten |
|---|---|
| E-Mail-Adresse | Pflicht |
| Passwort + [anzeigen] | Pflicht |
| [Passwort vergessen?] | eigene Ansicht: E-Mail eintragen → Link per E-Mail, gilt 30 Minuten und nur einmal (Vorschlag) |
| [Anmelden] | → Startseite der Rolle (siehe [README](README.md#startscreen-und-startlogik)) |

**Karte „Regeln für die Anmeldung am PC“** (Inhalt für die Umsetzung, nicht unbedingt als Text auf der Seite):
- E-Mail-Adresse und Passwort; Demo: „Es gibt keinen zweiten Faktor“ ↔ `CLAUDE.md`: zweiter Faktor (TOTP/Passkey) laut Schema **[Klären]**.
- Sperre: nach 5 falschen Versuchen 15 Minuten („Danach kannst du es wieder versuchen oder über ‚Passwort vergessen?‘ ein neues Passwort festlegen.“).
- Passwort mindestens 12 Zeichen (Vorschlag).
- Automatische Abmeldung nach 30 Minuten ohne Eingabe (Vorschlag).
- Zugänge legt der Administrator an (`PC-03`).

**[Demo]:** „Demo – anmelden als …“ mit Schaltflächen je Rolle und [Zurücksetzen]; Link „‹ Zur Handy-App (Personenwahl)“.

Technik (`CLAUDE.md`): Sitzung im HttpOnly-/Secure-/SameSite-Cookie, Rate-Limit, jede Anmeldung im Protokoll.

## Rahmen (alle Seiten nach der Anmeldung)

- **Seitenleiste links:** Logo, Menü je Rolle (Einträge und Unterpunkte, aktiver Eintrag hervorgehoben,
  rote Zähler z. B. „Freigabe 9“), unten Name, Rolle, bei Polier/Bauleiter [Auf dem Handy ansehen], [Abmelden].
- **Kopf des Inhalts:** Brotkrumen („Mitarbeiter › Stammdaten“, oft mit „Stand …“), Seitentitel, rechts Hauptaktionen
  (z. B. „+ Mitarbeiter anlegen“) oder Umschalter Monat.
- Rollen und Menüs: [README](README.md#rollen-und-menüs).

## `PC-03` Benutzer und Rollen (PDF 82) – [Kern]

Einziger Bildschirm des Administrators. Hinweis oben: „Der Administrator verwaltet nur. Stunden, Abwesenheiten,
Krankschreibungen, Löhne, Kosten und Stundensätze der Nachunternehmer sieht er nicht.“

**Karte „Neuer Benutzer“:** Name · E-Mail (für Einladung und PC-Anmeldung) · Erste Rolle (firmenweit, Auswahl) ·
[Anlegen und einladen] → „Angelegt und eingeladen. Der Link gilt 7 Tage.“ (E-Mail-Einladung für PC-Benutzer). „Mitarbeiter-Stammdaten wie Eintritt und Urlaubsanspruch pflegt Personal / HR / Lohn, nicht der Administrator.“

**Liste links:** Filter „Rolle: alle (n)“; je Person Name, Rolle, Status (aktiv, gesperrt, ohne [App]).

**Detail rechts (gewählte Person):**
- Name, E-Mail.
- Rolle firmenweit (Auswahl: Mitarbeiter gewerblich, Vorarbeiter, Helfer, Polier, Bauleiter, Oberbauleitung, Einkauf,
  Personal/HR/Lohn, Geschäftsleitung, Administrator).
- Rollen je Baustelle: Liste „Polier · 25050 …“ mit Herkunft „aus der Baustellenliste“ (gesetzt in `PC-60`) oder mit [Entfernen];
  neue Zeile: Baustelle + Rolle + [Rolle je Baustelle hinzufügen] (Beispiel im Protokoll: „Vorarbeiter mit Polierrolle“).
- Aktionen: [Einladung erneut senden] · [PIN / Passwort zurücksetzen] · [Zugang sperren].

**Karte „Vertretung des Lohnbüros“:** nur Anzeige; die Geschäftsleitung schaltet sie (`PC-90`).

**Karte „Protokoll (nur technische Einträge)“:** Zeit, Wer, Was – Anmeldungen und Rechteänderungen, keine Inhalte.

Klickpfade:
- Neue Person: `PC-03 → Neuer Benutzer → [Anlegen und einladen]` → (gewerblich) Brief mit Einmal-Passwort aus `PC-20`.
- Rolle je Baustelle: `PC-03 → Person wählen → Baustelle + Rolle → [Rolle je Baustelle hinzufügen]`.
- Handy verloren: `PC-03` oder `PC-20 → [Zugang sperren]` → Handy zeigt `Z-06`.

**Zwei Wege zum Zugang** (TempoVibe):
- **PC-Benutzer** (Büro, Leitung, Einkauf, Polier/Bauleiter am PC): Administrator legt an → E-Mail-Einladung, Link 7 Tage.
- **Handy-App** (gewerbliche Mitarbeiter, NU-Personen): Lohnbuchhaltung erstellt in `PC-20` den Registrierungsbrief mit
  Einmal-Passwort (bis die Büro-Seiten in Tempo stehen: `bin/console tempo:access:issue-letter`).

Weitere Regeln aus dem Code: Rollen je Baustelle als Bauleitung, Polier oder „Vorarbeiter mit Polierrolle“; jede Rechteänderung steht
im technischen Protokoll. Wird die Oberbauleitung gewechselt (`PC-90`), wird die bisherige als Bauleiter geführt.

**[Klären]:** Rollen je Baustelle kommen doppelt zustande (aus `PC-60` und von Hand hier) – welche gilt bei Widerspruch?
