<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Database foundation (tempo-4sr): app roles, request context, audit log, row level security.
 *
 * Based on TempoVibe docs/datenbankschema.sql, sections 14 and 15 (protokoll.eintrag, se_app, se_loeschlauf,
 * se.ich(), se.hat_rolle(), protokoll.aufzeichnen()), with English names (docs/database/naming.md). Deviations,
 * reasons in docs/database/foundation.md:
 * - roles tempo_app / tempo_purge instead of se_app / se_loeschlauf; the login user switches to tempo_app per request
 *   (SET ROLE), migrations and console commands keep the owner,
 * - context settings app.person_id, app.role, app.channel, app.reason (app.rolle/app.warum in TempoVibe);
 *   app.channel (mobile/office) and app.request_id (docs/api/logging.md) are new and land in the audit log,
 * - sha256() instead of pgcrypto's digest() (no extension needed, Supabase keeps pgcrypto in another schema),
 * - secret hashes (*_hash columns) are masked in the audit log, device.last_seen_at alone is not logged,
 * - tempo.has_role() without stand-ins for now: tempo.stand_in comes with the master data (tempo-6di.3).
 */
final class Version20261211220000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Foundation: roles tempo_app/tempo_purge, context functions, audit log, RLS';
    }

    public function up(Schema $schema): void
    {
        // --- Roles (cluster-wide, so only if missing; test and dev databases share them) -------------------------
        $this->addSql(<<<'SQL'
            DO $$ BEGIN
              IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tempo_app') THEN CREATE ROLE tempo_app NOLOGIN; END IF;
              IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'tempo_purge') THEN CREATE ROLE tempo_purge NOLOGIN; END IF;
            END $$
            SQL);
        // The login user must be allowed to SET ROLE (a superuser may anyway; Supabase's postgres is not one)
        $this->addSql('GRANT tempo_app, tempo_purge TO CURRENT_USER');

        $this->addSql('CREATE SCHEMA IF NOT EXISTS audit');

        // --- Context of the request ------------------------------------------------------------------------------
        $this->addSql(<<<'SQL'
            CREATE FUNCTION tempo.current_person_id() RETURNS uuid LANGUAGE sql STABLE AS
            $$ SELECT nullif(current_setting('app.person_id', true), '')::uuid $$
            SQL);
        $this->addSql(<<<'SQL'
            CREATE FUNCTION tempo.has_role(p_role text) RETURNS boolean
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = tempo, pg_catalog AS $$
              SELECT EXISTS (SELECT 1 FROM tempo.person_role r
                             WHERE r.person_id = tempo.current_person_id() AND r.role = p_role
                               AND r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date))
            $$
            SQL);
        $this->addSql("COMMENT ON FUNCTION tempo.has_role(text) IS 'Has the signed-in person (app.person_id) this company-wide role today? Stand-ins follow with tempo.stand_in.'");

        // --- Audit log: append only, hash chain --------------------------------------------------------------------
        $this->addSql(<<<'SQL'
            CREATE TABLE audit.entry (
              id             bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
              occurred_at    timestamptz NOT NULL DEFAULT now(),
              person_id      uuid,
              role           text,
              channel        text CHECK (channel IN ('mobile', 'office')),
              kind           text NOT NULL CHECK (kind IN ('technical', 'business')),
              action         text NOT NULL CHECK (action IN ('INSERT', 'UPDATE', 'DELETE', 'SIGN_IN', 'READ', 'EXPORT')),
              table_name     text NOT NULL,
              record_id      text,
              old_values     jsonb,
              new_values     jsonb,
              reason         text,
              request_id     text,
              previous_hash  bytea,
              hash           bytea NOT NULL
            )
            SQL);
        $this->addSql('CREATE INDEX entry_record ON audit.entry (table_name, record_id)');
        $this->addSql("COMMENT ON TABLE audit.entry IS 'Change log, append only. person_id/role/channel/reason come from app.* of the request'");
        $this->addSql("COMMENT ON COLUMN audit.entry.request_id IS 'X-Request-Id of the request, links the entry with the logs (docs/api/logging.md)'");
        $this->addSql("COMMENT ON COLUMN audit.entry.role IS 'Current roles of the person at the time, comma separated'");

        $this->addSql(<<<'SQL'
            CREATE FUNCTION audit.set_hash() RETURNS trigger
            LANGUAGE plpgsql AS $$
            DECLARE v_previous bytea;
            BEGIN
              PERFORM pg_advisory_xact_lock(4711);
              SELECT hash INTO v_previous FROM audit.entry ORDER BY id DESC LIMIT 1;
              NEW.previous_hash := v_previous;
              NEW.hash := sha256(convert_to(
                coalesce(encode(v_previous, 'hex'), '') || NEW.occurred_at::text || coalesce(NEW.person_id::text, '') ||
                coalesce(NEW.role, '') || coalesce(NEW.channel, '') || NEW.kind || NEW.action || NEW.table_name ||
                coalesce(NEW.record_id, '') || coalesce(NEW.old_values::text, '') || coalesce(NEW.new_values::text, '') ||
                coalesce(NEW.reason, '') || coalesce(NEW.request_id, ''),
                'UTF8'));
              RETURN NEW;
            END $$
            SQL);
        $this->addSql('CREATE TRIGGER entry_hash BEFORE INSERT ON audit.entry FOR EACH ROW EXECUTE FUNCTION audit.set_hash()');

        // Generic guard for append-only tables (audit log now; clock events, confirmations, exports later)
        $this->addSql(<<<'SQL'
            CREATE FUNCTION audit.append_only() RETURNS trigger
            LANGUAGE plpgsql AS $$
            BEGIN
              RAISE EXCEPTION 'Table %.% is append only (no update, no delete)', TG_TABLE_SCHEMA, TG_TABLE_NAME
                USING ERRCODE = 'insufficient_privilege';
            END $$
            SQL);
        $this->addSql('CREATE TRIGGER entry_append_only BEFORE UPDATE OR DELETE ON audit.entry FOR EACH ROW EXECUTE FUNCTION audit.append_only()');
        $this->addSql('CREATE TRIGGER entry_no_truncate BEFORE TRUNCATE ON audit.entry FOR EACH STATEMENT EXECUTE FUNCTION audit.append_only()');

        // record(kind, key column, ignored columns): ignored columns alone do not create an entry,
        // columns ending in _hash are masked (a secret hash does not belong into a log that many may read).
        $this->addSql(<<<'SQL'
            CREATE FUNCTION audit.record() RETURNS trigger
            LANGUAGE plpgsql SECURITY DEFINER SET search_path = tempo, audit, pg_catalog AS $$
            DECLARE
              v_old jsonb; v_new jsonb; v_key text; v_ignored text[]; v_column text;
            BEGIN
              IF TG_OP <> 'INSERT' THEN v_old := to_jsonb(OLD); END IF;
              IF TG_OP <> 'DELETE' THEN v_new := to_jsonb(NEW); END IF;
              v_key := coalesce(v_new, v_old) ->> coalesce(TG_ARGV[1], 'id');
              v_ignored := coalesce(string_to_array(nullif(TG_ARGV[2], ''), ','), ARRAY[]::text[]);

              IF TG_OP = 'UPDATE' AND (v_old - v_ignored) = (v_new - v_ignored) THEN
                RETURN NEW;
              END IF;

              FOR v_column IN SELECT k FROM jsonb_object_keys(coalesce(v_new, v_old)) AS k WHERE k LIKE '%\_hash' LOOP
                IF v_old ? v_column AND v_old ->> v_column IS NOT NULL THEN
                  v_old := jsonb_set(v_old, ARRAY[v_column], '"***"');
                END IF;
                IF v_new ? v_column AND v_new ->> v_column IS NOT NULL THEN
                  v_new := jsonb_set(v_new, ARRAY[v_column],
                    CASE WHEN TG_OP = 'UPDATE' AND (to_jsonb(OLD) -> v_column) IS DISTINCT FROM (to_jsonb(NEW) -> v_column)
                         THEN '"*** (changed)"' ELSE '"***"' END::jsonb);
                END IF;
              END LOOP;

              INSERT INTO audit.entry (person_id, role, channel, kind, action, table_name, record_id, old_values, new_values, reason, request_id)
              VALUES (tempo.current_person_id(),
                      nullif(current_setting('app.role', true), ''),
                      nullif(current_setting('app.channel', true), ''),
                      coalesce(TG_ARGV[0], 'business'), TG_OP, TG_TABLE_NAME, v_key, v_old, v_new,
                      nullif(current_setting('app.reason', true), ''),
                      nullif(current_setting('app.request_id', true), ''));
              RETURN coalesce(NEW, OLD);
            END $$
            SQL);

        // Business tables (TempoVibe list, only what exists so far) and technical tables (admin sees only these)
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.person FOR EACH ROW EXECUTE FUNCTION audit.record('business')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.person_role FOR EACH ROW EXECUTE FUNCTION audit.record('technical', 'person_id')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.account FOR EACH ROW EXECUTE FUNCTION audit.record('technical', 'person_id', 'updated_at')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.invitation FOR EACH ROW EXECUTE FUNCTION audit.record('technical')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.device FOR EACH ROW EXECUTE FUNCTION audit.record('technical', 'id', 'last_seen_at')");
        // Deliberately without audit: tempo.office_session (activity on every request; sign-ins get their own entries, tempo-6tm.6)

        // --- Row level security --------------------------------------------------------------------------------------
        $this->addSql('ALTER TABLE audit.entry ENABLE ROW LEVEL SECURITY');
        $this->addSql(<<<'SQL'
            CREATE POLICY entry_read ON audit.entry FOR SELECT TO tempo_app
              USING (tempo.has_role('management') OR tempo.has_role('commercial_management') OR tempo.has_role('payroll')
                     OR (kind = 'technical' AND tempo.has_role('admin')))
            SQL);
        // Access tables stay without RLS: sign-in reads them before a person is known. Business tables get their
        // policies with their migrations (tempo-6di.1 and later).

        // --- Privileges -------------------------------------------------------------------------------------------------
        $this->addSql('GRANT USAGE ON SCHEMA tempo, audit TO tempo_app');
        $this->addSql('GRANT SELECT, INSERT, UPDATE ON ALL TABLES IN SCHEMA tempo TO tempo_app');
        $this->addSql('GRANT USAGE ON ALL SEQUENCES IN SCHEMA tempo TO tempo_app');
        $this->addSql('GRANT SELECT ON audit.entry TO tempo_app'); // entries only come from triggers
        $this->addSql('ALTER DEFAULT PRIVILEGES IN SCHEMA tempo GRANT SELECT, INSERT, UPDATE ON TABLES TO tempo_app');
        $this->addSql('ALTER DEFAULT PRIVILEGES IN SCHEMA tempo GRANT USAGE ON SEQUENCES TO tempo_app');
        // No DELETE for the app. Deleting only the purge run after the retention period (tempo-hm8.4):
        $this->addSql('GRANT USAGE ON SCHEMA tempo TO tempo_purge');
        $this->addSql('GRANT SELECT, DELETE ON ALL TABLES IN SCHEMA tempo TO tempo_purge');
        $this->addSql('ALTER DEFAULT PRIVILEGES IN SCHEMA tempo GRANT SELECT, DELETE ON TABLES TO tempo_purge');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER DEFAULT PRIVILEGES IN SCHEMA tempo REVOKE ALL ON TABLES FROM tempo_app, tempo_purge');
        $this->addSql('ALTER DEFAULT PRIVILEGES IN SCHEMA tempo REVOKE ALL ON SEQUENCES FROM tempo_app');
        $this->addSql('REVOKE ALL ON ALL TABLES IN SCHEMA tempo FROM tempo_app, tempo_purge');
        $this->addSql('REVOKE ALL ON ALL SEQUENCES IN SCHEMA tempo FROM tempo_app');
        $this->addSql('REVOKE ALL ON SCHEMA tempo FROM tempo_app, tempo_purge');
        foreach (['person', 'person_role', 'account', 'invitation', 'device'] as $table) {
            $this->addSql("DROP TRIGGER audit ON tempo.$table");
        }
        $this->addSql('DROP SCHEMA audit CASCADE');
        $this->addSql('DROP FUNCTION tempo.has_role(text)');
        $this->addSql('DROP FUNCTION tempo.current_person_id()');
        // The roles stay: they are cluster-wide and may be used by other databases (test)
    }
}
