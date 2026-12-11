<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Master data (tempo-6di.3), after TempoVibe docs/datenbankschema.sql sections 1, 2 and 13 (names: docs/database/naming.md):
 * - tempo.site, tempo.person_site_role (site manager, site foreman, foreman per site), tempo.stand_in
 * - tempo.person_working_time, tempo.person_vacation_entitlement (valid from)
 * - tempo.setting with the start values of the schema
 * - tempo.roles_of() with stand-ins; tempo.has_role(), tempo.has_permission(), tempo.on_site() for the policies
 *
 * person_site_role has an own id (the schema's key person/site/role/from is UNIQUE): Doctrine takes no date in a key.
 * Who changed what is in audit.entry. Columns "created_by"/"changed_by" are kept where the schema has them,
 * except for tempo.setting (rows must survive a TRUNCATE of persons in tests, the audit log names the person).
 */
final class Version20261211235000 extends AbstractMigration
{
    private const TABLES = ['site', 'person_site_role', 'stand_in', 'person_working_time', 'person_vacation_entitlement', 'setting'];

    public function getDescription(): string
    {
        return 'Master data: site, person_site_role, stand_in, working time, vacation entitlement, setting';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.site (
              id               uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              cost_center      text NOT NULL UNIQUE,
              street           text,
              postal_code_city text,
              description      text,
              latitude         numeric(9,6),
              longitude        numeric(9,6),
              radius_meters    integer NOT NULL DEFAULT 300 CHECK (radius_meters > 0),
              location_check   boolean NOT NULL DEFAULT true,
              planned_hours    numeric(10,2),
              created_at       timestamptz(0) NOT NULL DEFAULT now(),
              created_by       uuid REFERENCES tempo.person(id),
              archived_at      timestamptz(0),
              archived_by      uuid REFERENCES tempo.person(id)
            )
            SQL);
        $this->addSql("COMMENT ON TABLE tempo.site IS 'Construction site (TempoVibe se.baustelle). cost_center is also in the export; latitude/longitude are the site, never a person'");

        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.person_site_role (
              id          uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              person_id   uuid NOT NULL REFERENCES tempo.person(id),
              site_id     uuid NOT NULL REFERENCES tempo.site(id),
              role        text NOT NULL REFERENCES tempo.role(key) CHECK (role IN ('site_manager', 'site_foreman', 'foreman')),
              valid_from  date NOT NULL DEFAULT current_date,
              valid_to    date,
              granted_by  uuid REFERENCES tempo.person(id),
              granted_at  timestamptz(0) NOT NULL DEFAULT now(),
              UNIQUE (person_id, site_id, role, valid_from),
              CHECK (valid_to IS NULL OR valid_to >= valid_from)
            )
            SQL);
        $this->addSql('CREATE INDEX person_site_role_site ON tempo.person_site_role (site_id, role)');
        $this->addSql("COMMENT ON TABLE tempo.person_site_role IS 'Roles per site: site_manager (Bauleitung), site_foreman (responsible foreman, also a foreman), foreman (Vorarbeiter)'");

        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.stand_in (
              id                     uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              represented_role       text NOT NULL REFERENCES tempo.role(key),
              standing_in_role       text NOT NULL REFERENCES tempo.role(key),
              standing_in_person_id  uuid REFERENCES tempo.person(id),
              valid_from             date NOT NULL,
              valid_to               date NOT NULL,
              enabled_by             uuid NOT NULL REFERENCES tempo.person(id),
              enabled_at             timestamptz(0) NOT NULL DEFAULT now(),
              ended_at               timestamptz(0),
              CHECK (valid_to >= valid_from),
              CHECK (represented_role <> standing_in_role)
            )
            SQL);
        $this->addSql("COMMENT ON TABLE tempo.stand_in IS 'Stand-in with period, e.g. accounting stands in for payroll (enabled by management). standing_in_person_id NULL = everyone with standing_in_role'");

        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.person_working_time (
              person_id        uuid NOT NULL REFERENCES tempo.person(id),
              valid_from       date NOT NULL,
              target_mon_thu   numeric(4,2) NOT NULL CHECK (target_mon_thu BETWEEN 0 AND 24),
              target_fri       numeric(4,2) NOT NULL CHECK (target_fri BETWEEN 0 AND 24),
              weekly_hours     numeric(4,2) CHECK (weekly_hours BETWEEN 0 AND 60),
              changed_by       uuid REFERENCES tempo.person(id),
              changed_at       timestamptz(0) NOT NULL DEFAULT now(),
              PRIMARY KEY (person_id, valid_from)
            )
            SQL);
        $this->addSql("COMMENT ON TABLE tempo.person_working_time IS 'Target hours per day with valid from (e.g. 8.50 Mon-Thu, 7.00 Fri); weekly_hours for part time and salaried'");

        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.person_vacation_entitlement (
              person_id      uuid NOT NULL REFERENCES tempo.person(id),
              valid_from     date NOT NULL,
              days_per_year  numeric(5,2) NOT NULL CHECK (days_per_year BETWEEN 0 AND 366),
              changed_by     uuid REFERENCES tempo.person(id),
              changed_at     timestamptz(0) NOT NULL DEFAULT now(),
              PRIMARY KEY (person_id, valid_from)
            )
            SQL);
        $this->addSql("COMMENT ON TABLE tempo.person_vacation_entitlement IS 'Vacation days per year with valid from; bookings come with the account (Phase 4)'");

        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.setting (
              key         text PRIMARY KEY,
              value       jsonb NOT NULL,
              changed_at  timestamptz(0) NOT NULL DEFAULT now()
            )
            SQL);
        $this->addSql("COMMENT ON TABLE tempo.setting IS 'Company-wide settings (TempoVibe se.einstellung). Who changed what: audit.entry'");
        // Start values of the schema; company_number is a placeholder (to be confirmed with the payroll office),
        // the letter with the one-time password is valid 14 days (CLAUDE.md, the schema still says 7)
        $this->addSql(<<<'SQL'
            INSERT INTO tempo.setting (key, value) VALUES
              ('company_number',                    '"123456"'),
              ('absence_cost_center_wage_earner',   '"180"'),
              ('absence_cost_center_salaried',      '"170"'),
              ('reminder_end_open',                 '{"after_hours": 2, "latest": "20:00"}'),
              ('reminder_send_day',                 '{"time": "06:30"}'),
              ('phone_clock_tolerance_minutes',     '5'),
              ('invitation_valid_days',             '14'),
              ('login_code_valid_minutes',          '15')
            SQL);

        // --- Roles of a person today, with stand-ins (TempoVibe se.hat_rolle) ------------------------------------
        $this->addSql(<<<'SQL'
            CREATE FUNCTION tempo.roles_of(p_person uuid) RETURNS SETOF text
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = tempo, pg_catalog AS $$
              SELECT r.role FROM tempo.person_role r
               WHERE r.person_id = p_person AND r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date)
              UNION
              SELECT s.represented_role FROM tempo.stand_in s
                JOIN tempo.person_role r ON r.role = s.standing_in_role AND r.person_id = p_person
                 AND r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date)
               WHERE s.ended_at IS NULL AND current_date BETWEEN s.valid_from AND s.valid_to
                 AND (s.standing_in_person_id IS NULL OR s.standing_in_person_id = p_person)
            $$
            SQL);
        $this->addSql("COMMENT ON FUNCTION tempo.roles_of(uuid) IS 'Company-wide roles of the person today, including roles held as a stand-in'");
        $this->addSql(<<<'SQL'
            CREATE OR REPLACE FUNCTION tempo.has_role(p_role text) RETURNS boolean
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = tempo, pg_catalog AS $$
              SELECT p_role IN (SELECT tempo.roles_of(tempo.current_person_id()))
            $$
            SQL);
        $this->addSql("COMMENT ON FUNCTION tempo.has_role(text) IS 'Has the signed-in person (app.person_id) this company-wide role today, itself or as a stand-in?'");

        // Rights in force (tempo.role_permission) for the policies: the same table the app checks
        $this->addSql(<<<'SQL'
            CREATE FUNCTION tempo.has_permission(p_permission text) RETURNS boolean
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = tempo, pg_catalog AS $$
              SELECT EXISTS (SELECT 1 FROM tempo.role_permission rp
                              WHERE rp.permission = p_permission AND rp.scope <> 'none'
                                AND rp.role IN (SELECT tempo.roles_of(tempo.current_person_id())))
            $$
            SQL);
        $this->addSql("COMMENT ON FUNCTION tempo.has_permission(text) IS 'Has the signed-in person the permission (any scope) by one of the roles today? docs/rights.md'");

        $this->addSql(<<<'SQL'
            CREATE FUNCTION tempo.on_site(p_site uuid, p_roles text[]) RETURNS boolean
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = tempo, pg_catalog AS $$
              SELECT EXISTS (SELECT 1 FROM tempo.person_site_role r
                              WHERE r.person_id = tempo.current_person_id() AND r.site_id = p_site AND r.role = ANY (p_roles)
                                AND r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date))
            $$
            SQL);
        $this->addSql("COMMENT ON FUNCTION tempo.on_site(uuid, text[]) IS 'Is the signed-in person on the site in one of the roles today (site_manager, site_foreman, foreman)?'");

        // --- Audit ---------------------------------------------------------------------------------------------------
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.site FOR EACH ROW EXECUTE FUNCTION audit.record('business')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.person_site_role FOR EACH ROW EXECUTE FUNCTION audit.record('business')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.stand_in FOR EACH ROW EXECUTE FUNCTION audit.record('technical')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.person_working_time FOR EACH ROW EXECUTE FUNCTION audit.record('business', 'person_id', 'changed_at')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.person_vacation_entitlement FOR EACH ROW EXECUTE FUNCTION audit.record('business', 'person_id', 'changed_at')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.setting FOR EACH ROW EXECUTE FUNCTION audit.record('technical', 'key', 'changed_at')");

        // --- Row level security (docs/database/foundation.md); writes follow the rights table -----------------------
        foreach (self::TABLES as $table) {
            $this->addSql("ALTER TABLE tempo.$table ENABLE ROW LEVEL SECURITY");
        }
        // Sites and roles per site: everyone signed in reads (clocking needs the site); sites.manage changes,
        // scheduling.assign may assign people on own sites (scope checked by the app)
        $this->addSql('CREATE POLICY site_read ON tempo.site FOR SELECT TO tempo_app USING (true)');
        $this->addSql("CREATE POLICY site_insert ON tempo.site FOR INSERT TO tempo_app WITH CHECK (tempo.has_permission('sites.manage'))");
        $this->addSql("CREATE POLICY site_update ON tempo.site FOR UPDATE TO tempo_app USING (tempo.has_permission('sites.manage')) WITH CHECK (tempo.has_permission('sites.manage'))");
        $this->addSql('CREATE POLICY person_site_role_read ON tempo.person_site_role FOR SELECT TO tempo_app USING (true)');
        $this->addSql("CREATE POLICY person_site_role_insert ON tempo.person_site_role FOR INSERT TO tempo_app WITH CHECK (tempo.has_permission('sites.manage') OR tempo.has_permission('scheduling.assign'))");
        $this->addSql("CREATE POLICY person_site_role_update ON tempo.person_site_role FOR UPDATE TO tempo_app USING (tempo.has_permission('sites.manage') OR tempo.has_permission('scheduling.assign')) WITH CHECK (tempo.has_permission('sites.manage') OR tempo.has_permission('scheduling.assign'))");
        // Stand-ins: everyone reads (who stands in for whom), management and admin switch them
        $this->addSql('CREATE POLICY stand_in_read ON tempo.stand_in FOR SELECT TO tempo_app USING (true)');
        $this->addSql("CREATE POLICY stand_in_insert ON tempo.stand_in FOR INSERT TO tempo_app WITH CHECK (tempo.has_role('management') OR tempo.has_role('admin'))");
        $this->addSql("CREATE POLICY stand_in_update ON tempo.stand_in FOR UPDATE TO tempo_app USING (tempo.has_role('management') OR tempo.has_role('admin')) WITH CHECK (tempo.has_role('management') OR tempo.has_role('admin'))");
        // Working time and vacation entitlement: the person itself, staff and payroll read; staff changes
        foreach (['person_working_time', 'person_vacation_entitlement'] as $table) {
            $this->addSql("CREATE POLICY {$table}_read ON tempo.$table FOR SELECT TO tempo_app USING (person_id = tempo.current_person_id() OR tempo.has_permission('staff.manage') OR tempo.has_permission('payroll.hours'))");
            $this->addSql("CREATE POLICY {$table}_insert ON tempo.$table FOR INSERT TO tempo_app WITH CHECK (tempo.has_permission('staff.manage'))");
            $this->addSql("CREATE POLICY {$table}_update ON tempo.$table FOR UPDATE TO tempo_app USING (tempo.has_permission('staff.manage')) WITH CHECK (tempo.has_permission('staff.manage'))");
        }
        // Settings: everyone reads, the admin changes existing keys (new keys only by migration)
        $this->addSql('CREATE POLICY setting_read ON tempo.setting FOR SELECT TO tempo_app USING (true)');
        $this->addSql("CREATE POLICY setting_update ON tempo.setting FOR UPDATE TO tempo_app USING (tempo.has_role('admin')) WITH CHECK (tempo.has_role('admin'))");
        $this->addSql('REVOKE INSERT ON tempo.setting FROM tempo_app');
    }

    public function down(Schema $schema): void
    {
        foreach (array_reverse(self::TABLES) as $table) {
            $this->addSql("DROP TABLE tempo.$table");
        }
        $this->addSql('DROP FUNCTION tempo.on_site(uuid, text[])');
        $this->addSql('DROP FUNCTION tempo.has_permission(text)');
        $this->addSql(<<<'SQL'
            CREATE OR REPLACE FUNCTION tempo.has_role(p_role text) RETURNS boolean
            LANGUAGE sql STABLE SECURITY DEFINER SET search_path = tempo, pg_catalog AS $$
              SELECT EXISTS (SELECT 1 FROM tempo.person_role r
                             WHERE r.person_id = tempo.current_person_id() AND r.role = p_role
                               AND r.valid_from <= current_date AND (r.valid_to IS NULL OR r.valid_to >= current_date))
            $$
            SQL);
        $this->addSql("COMMENT ON FUNCTION tempo.has_role(text) IS 'Has the signed-in person (app.person_id) this company-wide role today? Stand-ins follow with tempo.stand_in.'");
        $this->addSql('DROP FUNCTION tempo.roles_of(uuid)');
    }
}
