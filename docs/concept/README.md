# Konzept: Was aus TempoVibe wirklich gebraucht wird

Stand: 26.11.2026 · Quelle: `docs/TempoVibe_Bildschirme_2026-11-11.pdf` (92 Bildschirme auf 113 Seiten, Demo-Stand
64f44b7 vom 11.11.2026), abgeglichen mit `CLAUDE.md`, `docs/pwa/authentication.md`, `docs/porting-status.md` und mit dem
**Code von TempoVibe, Stand 4e7da8a vom 13.11.2026** (`src/App.tsx`, `src/screens/**`, `src/domain/store.tsx`, `components/Pc.tsx`).

Das PDF ist drei fachliche Commits älter als TempoVibe. Seitdem geändert: Zuschläge nach § 6 BRTV mit Art und Stunden,
Tagesabschluss in zwei Schritten (Fahrt entfernt), Anmeldung mit Registrierungsbrief und eigenem Passwort (PIN-Sperre entfernt).
Wo Code und PDF abweichen, gilt hier der Code. Was der Abgleich beantwortet hat und was offen bleibt:
[Abgleich mit TempoVibe](tempovibe-check.md).

Das PDF zeigt jeden Bildschirm der Demo einzeln, aber ohne Zusammenhang. Diese Dokumentation ordnet die
Bildschirme den beiden Softwareteilen zu, beschreibt die Klickpfade und trennt das, was gebaut wird, von
dem, was nur die Demo braucht oder inzwischen überholt ist.

## Die zwei Softwareteile

| Teil | Ordner | Gerät | Wer | Zweck |
|---|---|---|---|---|
| **Tempo** (App zum Stundenbuchen) | [`tempo/`](tempo/README.md) | Handy (PWA, 390 px) | Mitarbeiter, Vorarbeiter, Azubis, Polier, Bauleiter, Nachunternehmer-Personen | stempeln, Tag senden, Anträge; Freigabe auf der Baustelle |
| **Backoffice** (Desktop-App) | [`backoffice/`](backoffice/README.md) | PC (Browser, ab ca. 1280 px) | Personal / HR / Lohn, Oberbauleitung, Bauleiter, Polier, Einkauf, Geschäftsleitung, Administrator | übernehmen, exportieren, disponieren, auswerten, verwalten |

Polier und Bauleiter kommen in **beiden** Teilen vor: Auf dem Handy erledigen sie die Arbeit auf der Baustelle,
am PC dieselben Freigaben als Tabelle plus Disposition und Auswertungen. Beide Oberflächen benutzen dieselben
API-Operationen.

## Inhalt

- [Prozessketten über beide Teile](process-chains.md) – Stunden, Anträge, Ohne Handy, Helfer/NU, Onboarding
- [Abgleich mit TempoVibe](tempovibe-check.md) – beantwortete Fragen, Abweichungen PDF ↔ Code, was offen bleibt
- **Tempo (Handy)**
  - [Übersicht, Startlogik, Bildschirmliste](tempo/README.md)
  - [1 Start und Zugang](tempo/01-start-and-access.md)
  - [2 Mitarbeiter](tempo/02-worker.md)
  - [3 Polier](tempo/03-site-foreman.md)
  - [4 Bauleiter](tempo/04-site-manager.md)
  - [5 Nachunternehmer-Person](tempo/05-subcontractor.md)
  - [6 Bausteine und Querschnitt](tempo/06-components.md)
- **Backoffice (PC)**
  - [Übersicht, Startlogik, Rollen und Menüs](backoffice/README.md)
  - [1 Anmeldung, Rahmen, Administrator](backoffice/01-login-and-admin.md)
  - [2 Lohnbuchhaltung und Personal](backoffice/02-payroll-and-staff.md)
  - [3 Freigabe (Polier, Bauleiter, Oberbauleitung)](backoffice/03-approval.md)
  - [4 Baustellen, Kosten, Auswertungen](backoffice/04-sites-and-costs.md)
  - [5 Disposition](backoffice/05-disposition.md)
  - [6 Nachunternehmer](backoffice/06-subcontractors.md)
  - [7 Geschäftsleitung](backoffice/07-management.md)
  - [8 Bausteine](backoffice/08-components.md)

## Einstufung jedes Bildschirms

Jeder Bildschirm und jedes Element trägt eine dieser Marken:

| Marke | Bedeutung |
|---|---|
| **[Kern]** | wird gebraucht, gehört zur ersten Ausbaustufe einer Kette |
| **[Später]** | wird gebraucht, hängt aber nicht an der Stunden-Kette (z. B. Kosten, Nachträge) |
| **[Doppelt]** | Einstieg oder Bildschirm, der dieselbe Funktion wie ein anderer zeigt; wird nicht eigens gebaut, sondern verlinkt |
| **[Demo]** | existiert nur, damit man die Demo ohne Anmeldung durchklicken kann; entfällt |
| **[Entfällt]** | durch eine Entscheidung überholt (Quelle steht dabei) |
| **[Klären]** | offene fachliche Frage; steht zusätzlich in der Liste „Offene Punkte“ des jeweiligen Teils |

## Bildschirm-Kennungen

Damit Klickpfade kurz bleiben, hat jeder Bildschirm eine Kennung. Die Nummer in Klammern ist die Nummer im PDF.

- Tempo: `Z-…` Start und Zugang, `MA-…` Mitarbeiter, `P-…` Polier, `B-…` Bauleiter, `NU-…` Nachunternehmer
- Backoffice: `PC-…`

Klickpfade sind so geschrieben: `MA-01 Heute → [Arbeitsbeginn] → MA-02 Standort`.
Eckige Klammern = Schaltfläche oder Link, `Tab „…“` = Eintrag der unteren Leiste (Handy) bzw. der Seitenleiste (PC).

## Wichtigste Erkenntnisse aus der Durchsicht

1. **Der Startscreen der Demo ist kein echter Bildschirm.** „Als wer möchtest du die App ansehen?“ (1) ist
   die Personenwahl der Demo. In Tempo ist der Start die Anmeldung; danach entscheidet die Rolle, welche
   Startseite kommt (Tempo: `Z-00`, Backoffice: `PC-01`).
2. **Der Tagesabschluss hat zwei Schritte, nicht drei.** Das PDF zeigt noch „Zeiten → Zuschläge → Fahrt“.
   Laut Auftraggeber und TempoVibe-Code: 1. Zuschläge wählen (nur gewerbliche Mitarbeiter), 2. Tag prüfen und an den
   Polier senden. „Fahrt und Verpflegung“ (15) trägt der Mitarbeiter nicht ein, das ermittelt die Lohnbuchhaltung.
3. **Onboarding per Brief statt E-Mail.** „Einladung per E-Mail“ (2) und die PIN-Sperre (7) sind überholt, auch in
   TempoVibe: Brief mit Einmal-Passwort → eigenes Passwort → Datenschutz → Ausweis → Standort → fertig; das Handy
   bleibt angemeldet. „PIN ändern“ heißt jetzt „Passwort ändern“. Die PIN gibt es nur noch für Mitarbeiter ohne Handy
   (bestätigen auf dem Handy des Poliers).
4. **Viele Bildschirme kommen mehrfach vor.** „Stempeln vergessen“ gibt es als drei Bildschirme (melden beim
   Mitarbeiter, übernehmen beim Polier und beim Bauleiter) mit sechs Einstiegen, „Kosten 25050“ zweimal, „Mehr“ viermal, „Freigabe“ viermal
   (Handy und PC für Polier und Bauleiter). Gebaut wird jeweils **ein** Baustein mit Varianten je Rolle.
5. **Polier und Bauleiter sind auch Mitarbeiter.** Sie stempeln mit den Mitarbeiter-Bildschirmen
   (Polier: „Meine Zeit stempeln“; Bauleiter: „Meine Zeit“, ohne Standort). Ihr Tag geht eine Stufe höher zur
   Freigabe (Vier-Augen-Prinzip).
6. **Die Fachlogik ist auf den Bildschirmen sichtbar** (Pausenregeln, Zuschläge nach § 6 BRTV, Kontogrenzen
   150/100/50 h, Nachtzeit 20–05 Uhr, Feiertage Bayern, Betriebsurlaub). Sie gehört auf den Server; die
   Bildschirme zeigen nur das Ergebnis.
