<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Clocking (tempo-pl6.1, TempoVibe se.tag, se.stempelung, se.v_stempelung_gueltig; docs/pwa/offline.md):
 * - tempo.work_day: one day per person and date (German time; a shift over midnight belongs to the day of its start)
 * - tempo.clock_event: only appended. The id comes from the phone (idempotent). Undoing or correcting is a new row
 *   with replaces_id (cancelled = the replaced row is dropped without a replacement time)
 * - tempo.valid_clock_event: not replaced, not a cancelling row
 * Statuses beyond "open" and their changes follow with submitting the day (tempo-pl6.3).
 */
final class Version20261214140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Clocking: work_day, clock_event, valid_clock_event';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.work_day (
              id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              person_id    uuid NOT NULL REFERENCES tempo.person(id),
              work_date    date NOT NULL,
              status       text NOT NULL DEFAULT 'open' CHECK (status IN ('open', 'with_site_foreman', 'back_to_site_foreman', 'with_site_manager',
                             'with_senior_site_manager', 'approved', 'taken_over', 'exported')),
              created_at   timestamptz(0) NOT NULL DEFAULT now(),
              delete_on    date NOT NULL,
              UNIQUE (person_id, work_date)
            )
            SQL);
        $this->addSql("COMMENT ON TABLE tempo.work_day IS 'Work day per person and date in German time (TempoVibe se.tag); delete_on = longest retention (8 years, to be confirmed)'");

        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.clock_event (
              id               uuid PRIMARY KEY,
              work_day_id      uuid NOT NULL REFERENCES tempo.work_day(id),
              person_id        uuid NOT NULL REFERENCES tempo.person(id),
              kind             text NOT NULL CHECK (kind IN ('start', 'pause', 'resume', 'switch', 'end')),
              client_time      timestamptz(0) NOT NULL,
              client_time_iso  text,
              received_at      timestamptz(0) NOT NULL DEFAULT now(),
              site_id          uuid REFERENCES tempo.site(id),
              location         text NOT NULL DEFAULT 'none' CHECK (location IN ('matches', 'differs', 'none')),
              distance_meters  integer CHECK (distance_meters >= 0),
              reason           text,
              chosen_by_hand   boolean NOT NULL DEFAULT false,
              smoking          boolean NOT NULL DEFAULT false,
              origin           text NOT NULL CHECK (origin IN ('clocked', 'sent_later', 'added', 'foreman_no_phone', 'correction')),
              device_id        uuid REFERENCES tempo.device(id),
              recorded_by      uuid NOT NULL REFERENCES tempo.person(id),
              replaces_id      uuid REFERENCES tempo.clock_event(id),
              cancelled        boolean NOT NULL DEFAULT false,
              CHECK (location <> 'differs' OR distance_meters IS NOT NULL),
              CHECK (NOT cancelled OR replaces_id IS NOT NULL)
            )
            SQL);
        $this->addSql('CREATE INDEX clock_event_work_day ON tempo.clock_event (work_day_id)');
        $this->addSql('CREATE INDEX clock_event_person_time ON tempo.clock_event (person_id, client_time)');
        $this->addSql('CREATE INDEX clock_event_site_time ON tempo.clock_event (site_id, client_time)');
        $this->addSql('CREATE UNIQUE INDEX clock_event_one_replacement ON tempo.clock_event (replaces_id) WHERE replaces_id IS NOT NULL');
        $this->addSql("COMMENT ON TABLE tempo.clock_event IS 'Clock events, only appended (TempoVibe se.stempelung). id from the phone (UUID), smoking = smoking break (pause of a fixed 5 minutes unless ended earlier)'");
        $this->addSql("COMMENT ON COLUMN tempo.clock_event.client_time IS 'Time on the phone when tapped (UTC); client_time_iso keeps the original with its offset'");
        $this->addSql("COMMENT ON COLUMN tempo.clock_event.replaces_id IS 'This row replaces an older one; with cancelled the older one is dropped without a replacement (e.g. smoking break tapped by mistake)'");

        $this->addSql(<<<'SQL'
            CREATE VIEW tempo.valid_clock_event WITH (security_invoker = true) AS
            SELECT e.*,
                   abs(extract(epoch FROM (e.received_at - e.client_time))) >= 300 AND e.origin = 'clocked' AS phone_clock_differs
              FROM tempo.clock_event e
             WHERE NOT e.cancelled
               AND NOT EXISTS (SELECT 1 FROM tempo.clock_event n WHERE n.replaces_id = e.id)
            SQL);
        $this->addSql("COMMENT ON VIEW tempo.valid_clock_event IS 'Valid clock events: not replaced and not a cancelling row (TempoVibe se.v_stempelung_gueltig)'");
        $this->addSql('GRANT SELECT, INSERT, UPDATE ON tempo.work_day TO tempo_app');
        $this->addSql('GRANT SELECT, INSERT ON tempo.clock_event TO tempo_app');
        $this->addSql('GRANT SELECT ON tempo.valid_clock_event TO tempo_app');

        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.work_day FOR EACH ROW EXECUTE FUNCTION audit.record('business')");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.clock_event FOR EACH ROW EXECUTE FUNCTION audit.record('business')");

        // Row level security: the person itself; site foreman, foreman and site manager for events on their sites;
        // payroll and the senior site manager everything. Writing: only own events for now (others follow with
        // "hours for others", tempo-pl6.5). Clock events are never changed.
        $this->addSql('ALTER TABLE tempo.work_day ENABLE ROW LEVEL SECURITY');
        $this->addSql('ALTER TABLE tempo.clock_event ENABLE ROW LEVEL SECURITY');
        $this->addSql(<<<'SQL'
            CREATE POLICY clock_event_read ON tempo.clock_event FOR SELECT TO tempo_app USING (
              person_id = tempo.current_person_id()
              OR tempo.on_site(site_id, ARRAY['site_foreman', 'foreman', 'site_manager'])
              OR tempo.has_permission('payroll.hours') OR tempo.has_role('senior_site_manager'))
            SQL);
        $this->addSql('CREATE POLICY clock_event_insert ON tempo.clock_event FOR INSERT TO tempo_app WITH CHECK (person_id = tempo.current_person_id() AND recorded_by = tempo.current_person_id())');
        $this->addSql(<<<'SQL'
            CREATE POLICY work_day_read ON tempo.work_day FOR SELECT TO tempo_app USING (
              person_id = tempo.current_person_id()
              OR tempo.has_permission('payroll.hours') OR tempo.has_role('senior_site_manager')
              OR EXISTS (SELECT 1 FROM tempo.clock_event e WHERE e.work_day_id = work_day.id))
            SQL);
        $this->addSql('CREATE POLICY work_day_insert ON tempo.work_day FOR INSERT TO tempo_app WITH CHECK (person_id = tempo.current_person_id())');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP VIEW tempo.valid_clock_event');
        $this->addSql('DROP TABLE tempo.clock_event');
        $this->addSql('DROP TABLE tempo.work_day');
    }
}
