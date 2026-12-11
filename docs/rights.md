# Rechte: wer darf was

Stand: 11.12.2026 · Beads `tempo-6di.1` · Vorlage: TempoVibe `src/domain/rechte.ts`, `schutz.ts`, `docs/rechte.md`
(Commit `75c88bf`, Entscheidungen vom 09.12.2026)

**Wer welches Recht hat, ist einstellbar:** Die geltenden Rechte je Rolle stehen in der Tabelle `tempo.role_permission`
(Rolle, Recht, Bereich). Der Admin ändert sie im Office (Admin → Benutzer und Rollen, `tempo-6di.4`); jede Änderung
steht im Änderungsprotokoll (`audit.entry`, technisch: wer, wann, alt, neu). Andere Rollen können nur lesen, neue Zeilen
legt nur eine Migration an. Fest im Code bleiben **welche Rechte es gibt** (`Permission`) und **welche Operation welches
Recht braucht** (`ActionPermissions`). Rechte je einzelner Person gibt es bewusst nicht (Entscheidung 11.12.2026).

Die Tabelle unten zeigt die **Startwerte** (`api/src/Authorization/Domain/DefaultRights.php`), mit denen die Migration
`tempo.role_permission` füllt. Sie wird mit `bin/console tempo:rights:table` aus dem Code geschrieben; Tests schlagen
fehl, wenn Doku, Code und Startwerte der Datenbank auseinanderlaufen. Was der Admin später ändert, zeigt das Office.

**Bereich:** ● alle Baustellen · ◐ nur eigene Baustellen (Bauleitung: als Bauleiter eingetragen, Polier: als
verantwortlicher Polier eingetragen) · ○ nur die eigene Person · – nicht erlaubt.

**Spalten** sind die Rollen des Schemas (`tempo.role`): GL Geschäftsleitung, Lohn Personal/HR/Lohn, Kfm. L.
Kaufmännische Leitung, Buchh. Buchhaltung, Abr. Abrechnung, AV Arbeitsvorbereitung, OBL Oberbauleitung, BL Bauleitung,
VA Vorarbeiter, FA Facharbeiter, NU NU-Person. Die NU-Firma (Ansprechpartner) hat noch keine Rechte (Phase 7).

<!-- RIGHTS TABLE START (generated: bin/console tempo:rights:table, checked by a test) -->
| Recht | Schlüssel | GL | Admin | Lohn | Kfm. L. | Buchh. | Abr. | AV | OBL | Einkauf | BL | Polier | VA | FA | Helfer | NU |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| PC-Oberfläche (Office) benutzen | `office.use` | ● | ● | ● | ● | ● | ● | ● | ● | ● | ● | ● | – | – | – | – |
| Mitarbeiter-App: eigene Stunden stempeln, Anträge, Konto (/ma/…) | `app.worker` | – | – | ● | ● | ● | ● | ● | ● | ● | ● | ● | ● | ● | ● | ● |
| Polier-App (Handy) benutzen | `app.site_foreman` | – | – | – | – | – | – | – | – | – | – | ● | – | – | – | – |
| Bauleitungs-App (Handy) benutzen | `app.site_manager` | – | – | – | – | – | – | – | – | – | ● | – | – | – | – | – |
| NU-App benutzen | `app.subcontractor` | – | – | – | – | – | – | – | – | – | – | – | – | – | – | ● |
| Übersicht Geschäftsleitung (Urlaub zweite Stufe) | `office.management` | ● | – | – | – | – | – | – | – | – | – | – | – | – | – | – |
| Benutzer und Rollen verwalten | `office.admin` | – | ● | – | – | – | – | – | – | – | – | – | – | – | – | – |
| Polier am PC: Übersicht, Freigabe, Einteilung, Stunden für andere | `office.site_foreman` | – | – | – | – | – | – | – | – | – | – | ● | – | – | – | – |
| Bauleitung am PC: Übersicht, Freigabe, Gegenzeichnen, Widersprüche, Anträge | `office.site_manager` | – | – | – | – | – | – | – | – | – | ● | – | – | – | – | – |
| Tage der Bauleiter freigeben | `office.senior_site_manager` | – | – | – | – | – | – | – | ● | – | – | – | – | – | – | – |
| Stunden übernehmen, Export ZEITERF.DAT, Nachtstunden, Mehrstunden | `payroll.hours` | ● | – | ● | ● | – | – | – | – | – | – | – | – | – | – | – |
| Mitarbeiter-Stammdaten, Abwesenheiten, Betriebsurlaub | `staff.manage` | ● | – | ● | ● | – | – | – | – | – | – | – | – | – | – | – |
| „Krankschreibung ab dem 1. Tag“ je Person ändern | `staff.sick_note_day_one` | ● | ● | – | – | – | – | – | ● | – | – | – | – | – | – | – |
| Laufende Baustellen und Archiv | `sites.manage` | ● | – | ● | ● | ● | ● | ● | ● | ● | – | – | – | – | – | – |
| Projektkosten sehen | `costs.view` | ● | – | ● | ● | ● | ● | ● | ● | ● | ◐ | – | – | – | – | – |
| Nachträge erfassen | `costs.supplements` | ● | – | – | – | – | – | – | – | – | ● | – | – | – | – | – |
| Rechnungen buchen | `costs.book` | ● | – | ● | ● | ● | ● | ● | – | ● | – | – | – | – | – | – |
| Soll (Kalkulation) ändern | `costs.budget` | ● | – | ● | ● | ● | ● | ● | ● | – | – | – | – | – | – | – |
| Disposition sehen | `scheduling.view` | ● | – | ● | ● | ● | ● | ● | ● | ● | ● | – | – | – | – | – |
| Disposition: einteilen, Termine, Änderungen senden | `scheduling.assign` | ● | – | – | – | – | – | – | ● | – | ◐ | – | – | – | – | – |
| Nachunternehmer und ihre Unterlagen sehen | `subcontractors.view` | ● | – | ● | ● | ● | ● | ● | ● | ● | – | – | – | – | – | – |
| Nachunternehmer anlegen und Unterlagen pflegen | `subcontractors.edit` | ● | – | – | – | – | – | – | – | ● | – | – | – | – | – | – |
| Stundensätze der Nachunternehmer sehen | `subcontractors.rates` | ● | – | – | – | – | – | – | – | ● | – | – | – | – | – | – |
| Auswertung je Baustelle | `reports.site` | ● | – | ● | ● | ● | ● | ● | ● | ● | ● | ● | – | – | – | – |
| Auswertung je Mitarbeiter | `reports.person` | ● | – | ● | ● | – | – | – | ● | – | – | – | – | – | – | – |
| Auswertung Helfer und Nachunternehmer | `reports.subcontractors` | ● | – | ● | ● | ● | ● | ● | – | ● | – | – | – | – | – | – |
| In der Baustellen-Auswertung auf eine Person klicken (zur Auswertung je Mitarbeiter) | `reports.person_link` | ● | – | ● | ● | – | – | – | ● | – | – | – | – | – | – | – |
<!-- RIGHTS TABLE END -->

## Abweichungen von TempoVibe

1. **„Büro“ ist im Schema fünf Rollen.** Vorschlag A, **bestätigt am 11.12.2026**: Lohn und Kaufmännische Leitung bekommen
   alles, was „Büro“ in der Demo darf. Buchhaltung, Abrechnung und Arbeitsvorbereitung bekommen dasselbe ohne
   Lohn/Export, Personal-Stammdaten und Auswertung je Mitarbeiter (personenbezogene Daten). Die Zuordnung steht an
   einer Stelle (`DefaultRights::OFFICE_FULL`, `OFFICE_FINANCE`) und ist im Betrieb über `tempo.role_permission` änderbar.
2. **Mehrere Rollen je Person:** Die Demo kennt eine Rolle je Person, das Schema mehrere. Es gilt der weiteste Bereich
   über alle heute gültigen Rollen.
3. **Vorarbeiter als Polier** (TempoVibe `appRolle`): Ein Vorarbeiter, der verantwortlicher Polier einer aktiven
   Baustelle ist, bekommt zusätzlich die Rechte der Spalte Polier und die Polier-Startseite (`role` in
   `…/auth/me`). Lohn und Zuschläge richten sich weiter nach der echten Rolle. Greift, sobald es Baustellen gibt
   (`tempo.person_site_role` mit Rolle `site_foreman` auf einer nicht archivierten Baustelle, `DbalSiteResponsibility`).

## Prüfung im Server

| Was | Wo |
|---|---|
| Rechte der Person mit Bereich, für Menüs und Seiten der Apps | `GET /api/{mobile,office}/auth/me` → `permissions` (`{"costs.view": "own_sites", …}`) |
| Recht in einer Operation | `security: "is_granted('payroll.hours')"`, mit Bezug `is_granted('costs.view', Target::site(id))` |
| Fachliche Aktion (TempoVibe `AKTION_RECHT`) | `ActionPermissions::ACTIONS`, in der Operation `is_granted('action:createSite')`, bei Baustellen `is_granted('action:assign', [siteId])` |
| Entscheidung | `AccessDecider` (`can`, `canAct`) mit `RoleRights` (`DbalRoleRights`, einmal je Anfrage gelesen), Symfony-Voter `PermissionVoter` |
| Office-Anmeldung nur mit `office.use` | `OfficeLoginHandler` (erste Anmeldung mit dem Brief) |

Jede neue Operation nennt ihre Aktion in `ActionPermissions`; ein Test prüft für jede Aktion, dass mindestens eine Rolle
sie darf und mindestens eine nicht (wie TempoVibe `schutz.test.ts`). Die Datenbank prüft zusätzlich mit RLS
(`docs/database/foundation.md`).

## Was nicht in dieser Tabelle steht

Fachlogik, die bei ihren Ketten gebaut wird (wie in TempoVibe):

- **Vier-Augen-Prinzip und Freigabekette:** wer welchen Tag freigibt (`tagstatus.ts`, `noetigePoliere`,
  `noetigeBauleitung`), Phase 2
- **Krankmeldung:** wen der Mitarbeiter anruft, Eskalation (`krankAnrufBei`), Phase 4
- **Startseite und Handy-Menü** einer Rolle (`startVon`, `Rahmen.tsx`): `tempo-c5t`, `tempo-gig`
- **„Krankschreibung ab dem 1. Tag“:** eigene Aktion `changeSickNoteDayOne` statt der Sonderregel in
  `darfAktion('personAendern')`

## Zähler der Bauleitung (Entscheidungen 5–7 vom 09.12.2026)

„Gegenzeichnen“, „Urlaub und Anträge“ und „Widersprüche“ zählen bei der Bauleitung nur die eigenen Baustellen bzw.
Leute. Das setzen die Arbeitskorb-Abfragen um (`tempo-pl6.9`).
