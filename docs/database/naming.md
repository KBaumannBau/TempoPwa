# Namen in Datenbank und Code (Englisch)

Code, Dateien, Klassen, Tabellen, Spalten, API-Pfade und JSON-Felder sind **englisch** (CLAUDE.md).
Sichtbare Texte bleiben deutsch und laufen über `tx()`. Grundlage ist das deutsche Schema aus TempoVibe
(`docs/datenbankschema.sql`); diese Liste hält fest, wie wir die Begriffe übersetzen, damit alle dieselben Wörter benutzen.

## Bereits umgesetzt (Kontext Access, Schema `tempo`)

| TempoVibe (`se`) | Tempo (`tempo`) | Bemerkung |
|---|---|---|
| Schema `se` | `tempo` | |
| `rolle` (`schluessel`, `bezeichnung`, `je_baustelle`, `eigene_rolle`) | `role` (`key`, `label`, `per_site`, `own_staff`) | Bezeichnungen bleiben deutsch (Anzeige) |
| `person` (`pers_nr`, `vorname`, `nachname`, `beschaeftigung`, `taetigkeit`, `eintritt`, `austritt`, `unter_18`, `alleinerziehend`, `vorgesetzter_id`, `nutzt_app`, `handy_kontakt`, `angelegt_am`, `angelegt_von`, `gesperrt_am`) | `person` (`personnel_number`, `first_name`, `last_name`, `employment_type`, `job_title`, `entry_date`, `exit_date`, `under_18`, `single_parent`, `supervisor_id`, `uses_app`, `contact_phone`, `created_at`, `created_by`, `locked_at`) | `nu_firma_id` kommt mit den Nachunternehmern |
| `person_rolle` (`von`, `bis`, `vergeben_von`, `vergeben_am`) | `person_role` (`valid_from`, `valid_to`, `granted_by`, `granted_at`) | |
| – (Demo: `rechte.ts`, Konstante) | `role_permission` (`role`, `permission`, `scope` all/own_sites/self/none, `changed_at`) | neu: Rechte je Rolle in der Datenbank, vom Admin änderbar (`docs/rights.md`) |
| `baustelle` (`kst`, `strasse`, `plz_ort`, `massnahme`, `breite`, `laenge`, `radius_m`, `ortung_aktiv`, `stunden_soll`, `angelegt_am/_von`, `archiviert_am/_von`) | `site` (`cost_center`, `street`, `postal_code_city`, `description`, `latitude`, `longitude`, `radius_meters`, `location_check`, `planned_hours`, `created_at/_by`, `archived_at/_by`) | |
| `person_rolle_baustelle` (Rollen `bauleitung`/`polier`/`vorarbeiter`, `von`, `bis`, `vergeben_von/_am`) | `person_site_role` (`site_manager`/`site_foreman`/`foreman`, `valid_from`, `valid_to`, `granted_by/_at`) | eigene Spalte `id`, der Schlüssel des Schemas ist UNIQUE (Doctrine nimmt kein Datum im Schlüssel); `valid_to` darf der Tag vor `valid_from` sein = storniert, bevor es begann (Wechsel am selben Tag, nichts wird gelöscht) |
| `vertretung` (`vertretene_rolle`, `vertretende_rolle`, `vertretende_person_id`, `von`, `bis`, `geschaltet_von/_am`, `beendet_am`) | `stand_in` (`represented_role`, `standing_in_role`, `standing_in_person_id`, `valid_from`, `valid_to`, `enabled_by/_at`, `ended_at`) | |
| `person_arbeitszeit` (`gueltig_ab`, `soll_mo_do`, `soll_fr`, `wochenstunden`, `geaendert_von/_am`) | `person_working_time` (`valid_from`, `target_mon_thu`, `target_fri`, `weekly_hours`, `changed_by/_at`) | neu `employment_type`: die Gruppe wechselt mit Gültig-ab zusammen mit der Arbeitszeit (Demo: „Gruppe und Arbeitszeit gelten ab“); leer = wie in `person` |
| `person_kind` (`geburtsmonat`) | `person_child` (`birth_month`) | neu `created_at/_by`, `removed_at/_by`: ein entferntes Kind wird nicht gelöscht |
| – (Demo: `Person.auAbTag1`) | `person.sick_note_day_one` | Krankschreibung ab dem 1. Tag (EFZG § 5), Recht `staff.sick_note_day_one` |
| `person_urlaubsanspruch` (`gueltig_ab`, `tage_je_jahr`) | `person_vacation_entitlement` (`valid_from`, `days_per_year`) | |
| `einstellung` (`schluessel`, `wert`) | `setting` (`key`, `value`) | ohne `geaendert_von` (steht im Änderungsprotokoll); Schlüssel englisch: `betriebsnummer` → `company_number`, `kst_abwesenheit_gewerblich/_angestellt` → `absence_cost_center_wage_earner/_salaried`, `erinnerung_ende_offen` → `reminder_end_open`, `erinnerung_tag_senden` → `reminder_send_day`, `handy_uhr_abweichung_min` → `phone_clock_tolerance_minutes`, `einladung_gueltig_tage` → `invitation_valid_days` (14 statt 7), `anmeldecode_gueltig_min` → `login_code_valid_minutes` |
| `se.hat_rolle()`, `se.auf_baustelle()` | `tempo.roles_of()`, `tempo.has_role()`, `tempo.on_site()`; neu `tempo.has_permission()` (Rechte aus `role_permission`) | |
| `zugang` | `account` | neu: `username`; `fehlversuche` → `failed_attempts`, `gesperrt_bis` → `locked_until`, `sprache` → `language`, `intro_gesehen` → `intro_seen`, `registriert_am` → `registered_at` |
| `einladung` | `invitation` | `token_hash` → `secret_hash`, `gueltig_bis` → `valid_until`, `genutzt_am` → `used_at`, neu `revoked_at` |
| `zweiter_faktor` | `second_factor` | `art` → `kind` (`totp`/`passkey`), `geheimnis` → `totp_secret` (verschlüsselt, bytea), `bezeichnung` → `label`, `bestaetigt_am` → `confirmed_at`, `entfernt_am` → `removed_at`, neu `last_used_step` (Code nur einmal) |
| – | `recovery_code` | neu: Wiederherstellungscodes für den 2. Faktor (`code_hash` SHA-256, `used_at`, `revoked_at`) |
| `protokoll.anmeldung` (Demo) | `audit.sign_in()` → `audit.entry` (Aktion `SIGN_IN`) | keine eigene Tabelle, Ereignis und Kanal im Protokoll |
| `geraet` | `device` | `bezeichnung` → `label`, `schluessel_hash` → `key_hash`, `zuletzt_gesehen` → `last_seen_at`, `abgemeldet_am/_von` → `signed_out_at/_by` |
| Schema `protokoll`, `eintrag` | Schema `audit`, `entry` | `zeitpunkt` → `occurred_at`, `rolle` → `role`, `art` technisch/fachlich → `kind` `technical`/`business`, `aktion` ANMELDUNG/ABRUF → `SIGN_IN`/`READ`, `tabelle` → `table_name`, `eintrag_id` → `record_id`, `alt`/`neu` → `old_values`/`new_values`, `warum` → `reason`, neu `channel` |
| Rollen `se_app`, `se_loeschlauf`; `se.ich()`, `se.hat_rolle()`; `app.rolle`, `app.warum` | `tempo_app`, `tempo_purge`; `tempo.current_person_id()`, `tempo.has_role()`; `app.role`, `app.reason`, neu `app.channel` | siehe `foundation.md` |

Aufzählungswerte: `beschaeftigung` gewerblich/angestellt/azubi → `wage_earner`/`salaried`/`apprentice`;
`zugang_status` ohne/eingeladen/aktiv/gesperrt → `none`/`invited`/`active`/`locked`; `geraet_status` aktiv/abgemeldet →
`active`/`signed_out`.

Rollen: gl → `management`, kaufm_leitung → `commercial_management`, buchhaltung → `accounting`, lohnbuero → `payroll`,
abrechnung → `billing`, arbeitsvorbereitung → `work_preparation`, einkauf → `purchasing`, oberbauleitung →
`senior_site_manager`, bauleitung → `site_manager`, polier → `site_foreman`, vorarbeiter → `foreman`, facharbeiter →
`skilled_worker`, helfer → `helper`, nu_person → `subcontractor_worker`, nu_firma → `subcontractor_contact`, admin → `admin`.

## Fachbegriffe (Vorschlag für den Umbau)

| Deutsch | Englisch |
|---|---|
| Stundenerfassung | time tracking |
| Stempelung / stempeln | clock event / clock in, clock out |
| Arbeitstag (Tag) | work day |
| Tag senden / freigeben | submit day / approve day |
| Baustelle | construction site (`site`) |
| Polier / Bauleitung / Oberbauleitung | site foreman / site manager / senior site manager |
| Kolonne | crew |
| Zuschlag | allowance |
| Korrektur | correction |
| Antrag (Urlaub, Arbeitsbefreiung) | request (leave, special leave) |
| Konto (Arbeitszeitkonto) | time account |
| Lohnbuchhaltung | payroll |
| Nachunternehmer (NU) | subcontractor |
| Disposition / Einteilung | scheduling / assignment |
| Ausgang (Offline-Warteschlange) | outbox |
| Lesestand | read model |
| Tresor (Offline-Anmeldung) | vault |

## PWA: Ordner, Komponenten, CSS (aus TempoVibe)

Die Pfade der App (`/ma/…`, `/p/…`, `/b/…`, `/pc/…`, `/nu/…`) aus TempoVibe werden **englisch** (Entscheidung 11.12.2026: alles englisch, auch Endpunkte und Adressen in Mobile und Office). Umgestellt wird beim Übernehmen der jeweiligen Bildschirme, z. B. `/ma/heute` → `/worker/today`.

| TempoVibe | Tempo |
|---|---|
| `screens/ma`, `screens/polier`, `screens/bau`, `screens/pc`, `screens/nu` | `screens/worker`, `screens/site-foreman`, `screens/site-manager`, `screens/office`, `screens/subcontractor` |
| `Rahmen`, `Kopf`, Fußzeile, Hinweis auf neue Version | `Layout`, `Header`, `Footer`, `UpdateNotice` |
| `Teile.tsx` (`Knopf`, `Fueller`, Passwortfeld, `Seite`) | `Controls.tsx` (`Button`, `Spacer`, `PasswordField`, `Page`, `Loading`) |
| `Hinweis`, `LinkZeile`, `Weiter`, `Haken`, `Erledigt`, `ZeitFeld`, `Auswahl`, `PinFeld`, `Zurueck` | `Notice`, `LinkRow`, `Forward`, `Checkmark`, `Done`, `TimeField`, `Choice`, `PinPad`, `Back` |
| `Menue`, `punkte`, `startVon`, `mehrVon`, `MenuePunkt` | `Menu`, `MENUS`, `startPath`, `morePath`, `MenuKey` (`navigation.tsx`) |
| Icons `IUhr`, `IKalender`, `IBalken`, `IDokument`, `IMenue`, `IHaus`, `IHaken`, `ILeute`, `IFrage`, `IZurueck`, `IWeiter`, `IRunter`, `IRaucher`, `IHandyWeg`, `IOrt` | `IconClock`, `IconCalendar`, `IconBars`, `IconDocument`, `IconMenu`, `IconHouse`, `IconCheck`, `IconPeople`, `IconQuestion`, `IconBack`, `IconForward`, `IconDown`, `IconSmoking`, `IconNoPhone`, `IconLocation` |
| CSS `.kopf`, `.menue`, `.inhalt`, `.hinweis`, `.liste`, `.zeile`, `.wachs`, `.wahl`, `.haken`, `.gross-kreis`, `.pin-punkte`, `.tasten`, `.taste`, `.zwei`, `.drei`, `.knopf.riesig`/`.mittel`/`.raucher`/`.rahmen-rot` | `.header`, `.menu`, `.content`, `.notice`, `.list`, `.row`, `.grow`, `.choice`, `.checkmark`, `.big-circle`, `.pin-dots`, `.keys`, `.key`, `.two`, `.three`, `.button.huge`/`.medium`/`.smoking`/`.outline-red` |
| Adressen `/ma/heute`, `/ma/einteilung`, `/ma/konto`, `/ma/antraege`, `/ma/mehr` | `/worker/today`, `/worker/schedule`, `/worker/balance`, `/worker/requests`, `/worker/more` |
| `/p/heute`, `/p/freigabe`, `/p/kolonne`, `/p/auswertung`, `/p/mehr` | `/site-foreman/today`, `/site-foreman/approval`, `/site-foreman/crew`, `/site-foreman/evaluation`, `/site-foreman/more` |
| `/b/heute`, `/b/freigabe`, `/b/meine-zeit`, `/b/baustellen`, `/b/mehr` | `/site-manager/today`, `/site-manager/approval`, `/site-manager/my-time`, `/site-manager/sites`, `/site-manager/more` |
| `/nu/heute`, `/nu/stunden`, `/nu/nachweise`, `/nu/mehr`, `/hilfe` | `/subcontractor/today`, `/subcontractor/hours`, `/subcontractor/documents`, `/subcontractor/more`, `/help` |
| `i18n`: `Sprache`, `SPRACHEN`, `spracheWaehlen`, `nurDeutsch` | `Language`, `LANGUAGES`, `chooseLanguage`, `syncLanguage`, `germanOnly` |
| `offline/ruhe.ts`: `useBeschaeftigt`, `istRuhig` | `offline/idle.ts`: `useBusy`, `isIdle`, `setOutboxCheck` |
| Health: `datenbank`, `zeit`, `gestoert` | `database`, `time`, `degraded` / `unavailable` |

**Office** (TempoVibe `components/Pc.tsx`, Adressen `/pc/…`): `PcSeite` → `OfficePage`, `Pk` → `Button`, `Reiter` → `Tabs`,
`herunterladen` → `download`, `Aufklapper` → `Popover`, `Zaehler` → `Counter`, `InfoKnopf` → `InfoButton`, `ZuErledigen` →
`TaskList`, `PC_NAV` → `NAV`, `pcStart` → `startPath`, `darfRolle` → `can`. CSS: `.pc` → `.office`, `.pc-nav` → `.office-nav`,
`.pc-main` → `.office-main`, `.pc-kopf` → `.office-header`, `.pc-pfad` → `.office-path`, `.pc-karte` → `.office-card`,
`.leiste` → `.bar`, `.reiter` → `.tabs`, `.ktab` → `.ctable`, `.zahl-badge` → `.count-badge`, `.nav-zutun` → `.nav-todo`,
`.zu-erledigen` → `.to-do`, `.aufklapper` → `.popover`, `.zaehler` → `.counter`, `.ruhig` → `.quiet`, `.aktiv` → `.active`,
`.wer` → `.who`; Variablen `--flaeche-2` → `--surface-2`, `--r-feld`/`--r-karte` → `--r-field`/`--r-card`, `--fs-titel` →
`--fs-title` usw. Adressen:

| TempoVibe | Office (`/office/…`) | Recht |
|---|---|---|
| `/pc/gl` | `/management` | `office.management` |
| `/pc/admin` | `/admin`, Reiter `/admin/rights` (neu: Rechte je Rolle) | `office.admin` |
| `/pc/polier`, `…/freigabe`, `…/einteilung`, `…/helfer` | `/site-foreman`, `…/approval`, `…/assignment`, `…/hours-for-others` | `office.site_foreman` |
| `/pc/bl`, `…/freigabe`, `…/gegenzeichnen`, `…/widersprueche`, `…/antraege` | `/site-manager`, `…/approval`, `…/countersign`, `…/disputes`, `…/requests` | `office.site_manager` |
| `/pc/obl` | `/senior-site-manager` | `office.senior_site_manager` |
| `/pc/stunden`, `/pc/nachtstunden`, `/pc/mehrstunden` | `/payroll/hours`, `/payroll/night-hours`, `/payroll/overtime-salaried` | `payroll.hours` |
| `/pc/mitarbeiter`, `/pc/abwesenheiten`, `/pc/betriebsurlaub` | `/staff`, `/staff/absences`, `/staff/company-holidays` | `staff.manage` |
| `/pc/disposition` | `/scheduling` | `scheduling.view` |
| `/pc/baustellen`, `/pc/archiv` | `/sites`, `/sites/archive` | `sites.manage` |
| `/pc/projektkosten` | `/project-costs` | `costs.view` |
| `/pc/nu` | `/subcontractors` | `subcontractors.view` |
| `/pc/auswertung/baustelle`, `…/mitarbeiter`, `…/nu` | `/reports/site`, `/reports/person`, `/reports/subcontractors` | `reports.*` |

CSS-Klassen: `kopf` → `header`, `rahmen` → `layout` (als Knopfvariante `outline`), `inhalt` → `content`, `spalte` → `column`,
`fueller` → `spacer`, `knopf` → `button`, `hinweis` → `notice`, `karte` → `card`, `feld` → `field`, `eingabe` → `input`,
`klein` → `small`, `unter` → `subtitle`, `gross` → `large`, `fett` → `bold`, `mitte` → `center`, `sprach-wahl` →
`language-picker`, `fusszeile` → `footer`, Farben `blau`/`gruen`/`rot`/`dunkel` → `blue`/`green`/`red`/`dark`.
CSS-Variablen: `--blau*` → `--blue*`, `--gruen*` → `--green*`, `--rot` → `--red`, `--weiss` → `--white`, `--grau` → `--grey`,
`--rand` → `--border`, `--grund` → `--background`, `--feld` → `--field-border`, `--kopf` → `--header-height`.
