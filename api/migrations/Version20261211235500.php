<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Office sign-in completed (ADR 0005, steps 4 and 8; tempo-6tm):
 * - tempo.second_factor (TempoVibe se.zweiter_faktor): TOTP secret encrypted (sodium secretbox, key from the app secret),
 *   unconfirmed until the first correct code; last_used_step blocks replaying a code
 * - tempo.recovery_code: 10 one-time codes per person, only as SHA-256
 * - tempo.office_session.second_factor_at
 * - audit.sign_in(): one entry per sign-in, failed attempt, second factor and sign-out, with channel (action SIGN_IN)
 * - audit.record() also masks columns ending in _secret
 */
final class Version20261211235500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Office sign-in: second_factor, recovery_code, office_session.second_factor_at, audit.sign_in()';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.second_factor (
              id              uuid PRIMARY KEY,
              person_id       uuid NOT NULL REFERENCES tempo.person(id),
              kind            text NOT NULL CHECK (kind IN ('totp', 'passkey')),
              totp_secret     bytea NOT NULL,
              label           text,
              created_at      timestamptz(0) NOT NULL DEFAULT now(),
              confirmed_at    timestamptz(0),
              removed_at      timestamptz(0),
              last_used_step  bigint
            )
            SQL);
        $this->addSql("CREATE UNIQUE INDEX second_factor_one_active_totp ON tempo.second_factor (person_id) WHERE kind = 'totp' AND confirmed_at IS NOT NULL AND removed_at IS NULL");
        $this->addSql("COMMENT ON COLUMN tempo.second_factor.totp_secret IS 'TOTP secret, encrypted with a key derived from the app secret (never plain); masked in the audit log'");

        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.recovery_code (
              id          uuid PRIMARY KEY,
              person_id   uuid NOT NULL REFERENCES tempo.person(id),
              code_hash   text NOT NULL,
              created_at  timestamptz(0) NOT NULL DEFAULT now(),
              used_at     timestamptz(0),
              revoked_at  timestamptz(0)
            )
            SQL);
        $this->addSql('CREATE INDEX recovery_code_open ON tempo.recovery_code (person_id) WHERE used_at IS NULL AND revoked_at IS NULL');

        $this->addSql('ALTER TABLE tempo.office_session ADD second_factor_at timestamptz(0)');

        $this->addSql(<<<'SQL'
            CREATE OR REPLACE FUNCTION audit.record() RETURNS trigger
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

              FOR v_column IN SELECT k FROM jsonb_object_keys(coalesce(v_new, v_old)) AS k WHERE k LIKE '%\_hash' OR k LIKE '%\_secret' LOOP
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

        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.second_factor FOR EACH ROW EXECUTE FUNCTION audit.record('technical', 'id', 'last_used_step')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.recovery_code FOR EACH ROW EXECUTE FUNCTION audit.record('technical')");

        // Sign-ins get their own entries (tempo.office_session itself is not audited: activity on every request)
        $this->addSql(<<<'SQL'
            CREATE FUNCTION audit.sign_in(p_person uuid, p_channel text, p_event text, p_detail jsonb DEFAULT '{}') RETURNS void
            LANGUAGE sql SECURITY DEFINER SET search_path = audit, pg_catalog AS $$
              INSERT INTO audit.entry (person_id, role, channel, kind, action, table_name, record_id, new_values, request_id)
              VALUES (p_person,
                      (SELECT string_agg(r, ',' ORDER BY r) FROM tempo.roles_of(p_person) AS r),
                      p_channel, 'technical', 'SIGN_IN', 'account', p_person::text,
                      jsonb_build_object('event', p_event) || coalesce(p_detail, '{}'),
                      nullif(current_setting('app.request_id', true), ''))
            $$
            SQL);
        $this->addSql("COMMENT ON FUNCTION audit.sign_in(uuid, text, text, jsonb) IS 'Protocol of sign-ins (ADR 0005 step 8): event signed_in, sign_in_failed, second_factor_failed, signed_out, session_ended; channel mobile/office'");
        $this->addSql('REVOKE ALL ON FUNCTION audit.sign_in(uuid, text, text, jsonb) FROM PUBLIC');
        $this->addSql('GRANT EXECUTE ON FUNCTION audit.sign_in(uuid, text, text, jsonb) TO tempo_app');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP FUNCTION audit.sign_in(uuid, text, text, jsonb)');
        $this->addSql(<<<'SQL'
            CREATE OR REPLACE FUNCTION audit.record() RETURNS trigger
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
        $this->addSql('ALTER TABLE tempo.office_session DROP second_factor_at');
        $this->addSql('DROP TABLE tempo.recovery_code');
        $this->addSql('DROP TABLE tempo.second_factor');
    }
}
