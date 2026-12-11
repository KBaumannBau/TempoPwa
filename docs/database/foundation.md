# Datenbank-Grundlage: Rollen, Kontext, Protokoll, RLS

Stand: 11.12.2026 · Beads `tempo-4sr` · Migration `Version20261211220000` · Vorlage: TempoVibe `docs/datenbankschema.sql`,
Abschnitte 14 und 15.

## Rollen

| Rolle | Wofür | Rechte |
|---|---|---|
| Login-Benutzer aus `DATABASE_URL` (`tempo` lokal, `postgres` bei Supabase) | Besitzer der Tabellen, Migrationen, Konsolenbefehle | alles |
| `tempo_app` (NOLOGIN) | jede API-Anfrage | `SELECT`, `INSERT`, `UPDATE` im Schema `tempo`, **kein `DELETE`**; `audit.entry` nur lesen (über RLS) |
| `tempo_purge` (NOLOGIN) | Löschlauf nach Frist (`tempo-hm8.4`) | `SELECT`, `DELETE` im Schema `tempo` |

Die App verbindet sich weiter mit dem Login-Benutzer und wechselt **je Anfrage** mit `SET ROLE tempo_app`. Darum gilt
RLS auch dann, wenn der Login-Benutzer Superuser ist (lokal, CI). Neue Tabellen im Schema `tempo` bekommen die Rechte
über `ALTER DEFAULT PRIVILEGES` automatisch, solange der Login-Benutzer sie anlegt.

Abweichung von TempoVibe: `se_app`/`se_loeschlauf` heißen `tempo_app`/`tempo_purge`. Die Rollen gelten für den ganzen
Datenbank-Cluster; die Migration legt sie nur an, wenn sie fehlen, und gibt sie dem Login-Benutzer (`GRANT … TO
CURRENT_USER`, nötig bei Supabase).

## Kontext je Anfrage

Gesetzt **nur zentral** in `api/src/System/Infrastructure` (nie verstreut im Code):

| Einstellung | TempoVibe | Inhalt |
|---|---|---|
| `app.person_id` | `app.person_id` | angemeldete Person (`tempo.current_person_id()`) |
| `app.role` | `app.rolle` | alle heute gültigen Rollen der Person, kommagetrennt (bis das Rechte-Modell `tempo-6di.1` eine handelnde Rolle festlegt) |
| `app.channel` | – (neu) | `mobile` oder `office`, aus dem Pfad bzw. der Anmeldung (ADR 0005) |
| `app.reason` | `app.warum` | Grund einer Änderung, nur innerhalb einer Transaktion (`DatabaseSession::withReason()`) |
| `app.request_id`, `application_name` | – (neu) | Request-ID der Anfrage, steht in `audit.entry.request_id` und in `pg_stat_activity` (`docs/api/logging.md`) |

Ablauf einer Anfrage unter `/api`:

0. Jede Verbindung (Anfrage, Konsole, Tests): `SET TIME ZONE 'Europe/Berlin'` (`RequestContextDriver`). Damit sind
   `current_date` und `timestamptz::date` der **deutsche** Tag, auch zwischen 0 und 1 bzw. 2 Uhr (`tempo-d3x`).
   Gespeichert wird `timestamptz` weiter in UTC; nur Ausgaben als Text tragen den Versatz `+01:00`/`+02:00`.
1. `DatabaseSessionListener::activate` (vor der Firewall): `SET ROLE tempo_app`, Kanal aus dem Pfad. Auch die Anmeldung
   läuft also ohne Besitzerrechte.
2. Die Firewall meldet an (Geräte-Cookie oder Office-Sitzung).
3. `DatabaseSessionListener::identify` (nach der Firewall): `app.person_id`, `app.role`, `app.channel`.
4. Am Ende (`kernel.finish_request`, `kernel.terminate`): `RESET ROLE`, Einstellungen leeren.

Ist die Verbindung noch nicht offen, setzt `RequestContextDriver` (Doctrine-Middleware) den Kontext beim Verbinden.
Konsole und Migrationen aktivieren nichts und arbeiten als Besitzer.

## Änderungsprotokoll `audit.entry`

Entspricht `protokoll.eintrag`: nur anfügen (Trigger sperrt `UPDATE`, `DELETE`, `TRUNCATE`, auch für den Besitzer),
Prüfsummen-Kette (`previous_hash`, `hash`, SHA-256 mit `sha256()` statt pgcrypto), Einträge nur über Trigger
(`audit.record(kind, key column, ignored columns)`), Anmeldungen über `audit.sign_in(person, channel, event, detail)`.

| Tabelle | Art | Schlüssel | nicht protokolliert |
|---|---|---|---|
| `person` | `business` | `id` | |
| `person_role` | `technical` | `person_id` | |
| `account` | `technical` | `person_id` | Änderung nur von `updated_at` |
| `invitation` | `technical` | `id` | |
| `device` | `technical` | `id` | Änderung nur von `last_seen_at` |
| `office_session` | – | – | ganz (Aktivität bei jeder Anfrage; Anmeldungen stehen über `audit.sign_in()` als Aktion `SIGN_IN` im Protokoll) |
| `second_factor` | `technical` | `id` | Änderung nur von `last_used_step` |
| `recovery_code` | `technical` | `id` | |

Spalten auf `_hash` (Passwort, PIN, Brief, Gerät) und `_secret` (TOTP-Schlüssel) stehen im Protokoll nur als `***` bzw. `*** (changed)`. Neue
Fachtabellen bekommen ihren Trigger in ihrer Migration:

```sql
CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.<table>
  FOR EACH ROW EXECUTE FUNCTION audit.record('business');
```

Weitere nur-anfügen-Tabellen (Stempelungen, Statuswechsel, Exporte) nutzen `audit.append_only()` als
`BEFORE UPDATE`-Trigger.

## Row Level Security

- Hilfsfunktionen: `tempo.current_person_id()` (`se.ich()`), `tempo.roles_of(uuid)` (Rollen heute, mit Vertretung
  aus `tempo.stand_in`), `tempo.has_role(text)` (`se.hat_rolle()`), `tempo.on_site(uuid, text[])` (`se.auf_baustelle()`)
  und `tempo.has_permission(text)`: Policies prüfen damit dieselben, vom Admin änderbaren Rechte wie die App
  (`tempo.role_permission`, `docs/rights.md`). `app.role` enthält auch die Rollen aus einer Vertretung.
- `audit.entry`: lesen nur Geschäftsleitung, Kaufmännische Leitung und Lohn; Administrator nur `technical`.
- Zugangstabellen (`account`, `device`, `invitation`, `office_session`) bleiben **ohne** RLS: Die Anmeldung liest sie,
  bevor eine Person feststeht. Geschützt sind sie über die Rechte von `tempo_app` (kein `DELETE`).
- Fachtabellen bekommen ihre Policies mit ihrer Migration (`FOR … TO tempo_app`), nach der Rechte-Tabelle
  (`tempo-6di.1`).

## Tests

`api/tests/System/Database/`: Rolle und Kontext, Kontext bei später geöffneter Verbindung, Protokoll mit Wer/Was/Warum,
maskierte Hashes, nur anfügen und Kette, kein `DELETE` für die App, Lesen des Protokolls je Rolle, und über die API:
Abmelden am Handy steht mit Person, Rolle und Kanal im Protokoll.
