# 5 Nachunternehmer-Person (Handy)

PDF-Abschnitt „Handy: Nachunternehmer“ (Nr. 33–36), abgeglichen mit TempoVibe 4e7da8a (`screens/nu/Nu.tsx`).
Für Personen von Nachunternehmer-Firmen, die selbst stempeln. Personen **ohne** App schreibt der Polier (`P-10`).
Laut `porting-status.md` kommt dieser Bereich nach der Stunden-Kette und den Anträgen: Marke **[Später]**.

Die NU-Person stempelt wie ein Mitarbeiter, hat aber kein Konto, keine Anträge, keine Zuschläge und keinen Prüfschritt.
Sie darf nur auf der eingeteilten Baustelle arbeiten (kein Baustellenwechsel). Ihre Stunden gehen nicht an die
Lohnbuchhaltung, sondern dienen der Rechnungsprüfung (`PC-81`). Lohn zahlt ihre Firma.

## Navigation

```
Tabs: Heute (NU-01) · Stunden (NU-02) · Nachweise (NU-03) · Mehr (NU-04)
NU-01 → Hinweis Mindestlohnerklärung → NU-03
NU-01 → [Start] → [Pause] / [Weiter arbeiten] / [Arbeitsende] → [Tag an Polier senden] → P-02
NU-01 → Falsche Baustelle? → [Falsche Baustelle melden] → Nachricht in PC-70 Disposition
```

## `NU-01` Heute (PDF 33)

- Datum, Gruß, „Firma · Nachunternehmer“.
- Hinweis gelb: „Mindestlohnerklärung Vormonat: bitte unterschreiben.“ → `NU-03`.
- Karte Einteilung („Laut Einteilung · Standort passt“, Baustelle, „Melden bei Polier …“) oder „Heute nicht eingeteilt“.
- Zustände wie `MA-01`, aber einfacher:

| Zustand | Inhalt | Aktion |
|---|---|---|
| aus | „Tippe auf Start, wenn du auf der Baustelle bist.“ | [Start] (gesperrt ohne Einteilung) |
| Arbeit / Pause | läuft seit …, Zähler, Pausen heute | [Pause], [Arbeitsende] bzw. [Weiter arbeiten] |
| fertig | Arbeitsende, Pausen, gearbeitet | [Tag an Polier senden]; danach „Tag gesendet. Er prüft deine Stunden und gibt sie frei.“ |

- Standorthinweis: nur beim Tippen auf Start, Pause und Ende verglichen, nicht gespeichert.
- Aufklappbar „Falsche Baustelle? Polier anrufen oder melden“: „Du darfst nur auf der Baustelle arbeiten, für die du eingeteilt bist.
  Selbst wechseln geht nicht. Ruf deinen Polier an.“ + [Falsche Baustelle melden] → Nachricht oben in der Disposition (`PC-70`);
  danach „Gemeldet. Warte bitte auf die Antwort.“

## `NU-02` Meine Stunden (PDF 34)

- Je Woche (KW, Summe): Tag, Stunden, Zeiten, Status („nicht gestartet“, „wartet auf Polier“, „freigegeben“).
- „Deine Stunden gehen an die K. Baumann Baugesellschaft zur Prüfung der Rechnung deiner Firma. Lohn zahlt deine Firma.“

## `NU-03` Nachweise (PDF 35)

| Karte | Inhalt | Aktion |
|---|---|---|
| **Mindestlohn · Monat** | „Eine Unterschrift im Monat, für dich persönlich.“ Text der persönlichen Mindestlohnerklärung (Firma, Monat, Mindestlohn je Stunde). Unterschriftsfeld (Finger). Gespeichert: Name, Firma, Datum/Uhrzeit, Textversion, Unterschrift; PDF an die Verwaltung, nicht an die Firma. | [Unterschreiben und senden]; „Kannst du das nicht unterschreiben? Melde dich vertraulich im Büro.“ |
| **Ausweis** | Art, gültig bis, gesehen von (Rolle) am; Warnung „läuft bald ab“. Keine Kopie, keine Nummer. | – (Eintrag durch `MA-23` bzw. Büro) |
| **A1-Bescheinigung** | gültig bis | [Neue A1-Bescheinigung fotografieren] |

„Beispiel-Unterschrift (Demo)“ ist [Demo]. Rechtstext versioniert (`rechtstext`), Unterschrift in der Dateiablage.
Die Verwaltung kann einmal erinnern (`PC-80`).

## `NU-04` Mehr (PDF 36)

- Hilfe: Hilfe · Häufige Fragen · Einführung (NU-Fassung, 5 Schritte) · Datenschutz (Abschnitt „Für Nachunternehmer-Personen“).
- Für mich: Mitteilungen (`MA-19`) · Passwort ändern (`MA-22`) · Meine Geräte (`MA-21`).
- [Auf diesem Handy abmelden].
- Nur in der Demo: Standortvergleich, Andere Person wählen [Demo].

## Registrierung

In TempoVibe wie beim eigenen Mitarbeiter: Registrierungsbrief mit Benutzername und Einmal-Passwort (`Z-02`, Musterbrief
„Nachunternehmer-Person“), im Schritt „Ausweis“: Ausweis beim ersten Arbeitstag dem Polier oder im Büro zeigen.

## Offene Punkte NU

1. **Einladung:** `PC-80 → [Einladen]` sagt noch „Der Code geht an den Polier der Baustelle“, `Z-02` zeigt einen Brief.
   Vorschlag: Brief wie bei eigenen Mitarbeitern; wer ihn druckt und verschickt (Einkauf? Lohn?), ist offen.
2. **Benutzername:** NU-Personen haben keine Personalnummer; eigene Kennung nötig (`authentication.md`).
3. Mehrsprachigkeit wie beim Mitarbeiter (sieben Sprachen) – in TempoVibe schon vorhanden.
