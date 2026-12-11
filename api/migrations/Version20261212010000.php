<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Staff master data in the office (tempo-6di.5, TempoVibe /pc/mitarbeiter):
 * - tempo.person.sick_note_day_one: sick note required from the first day (EFZG § 5, TempoVibe auAbTag1)
 * - tempo.person_working_time.employment_type: the group (wage earner, salaried, apprentice) changes with valid from
 *   together with the working time (earliest the next month, the current month is in payroll). Without a row the
 *   group of tempo.person applies (deviation from the schema, docs/database/naming.md)
 * - tempo.person_child (TempoVibe se.person_kind): only month and year of birth, no name; removing sets removed_at
 */
final class Version20261212010000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Staff: sick note from day one, employment type with valid from, children';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tempo.person ADD sick_note_day_one boolean NOT NULL DEFAULT false');
        $this->addSql("COMMENT ON COLUMN tempo.person.sick_note_day_one IS 'Sick note required from the first day of illness (EFZG § 5 para. 1 sentence 3); changed by staff.sick_note_day_one'");

        $this->addSql("ALTER TABLE tempo.person_working_time ADD employment_type text CHECK (employment_type IN ('wage_earner', 'salaried', 'apprentice'))");
        $this->addSql('UPDATE tempo.person_working_time w SET employment_type = p.employment_type FROM tempo.person p WHERE p.id = w.person_id');
        $this->addSql("COMMENT ON COLUMN tempo.person_working_time.employment_type IS 'Group from valid_from (tariff rules); null = as in tempo.person'");

        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.person_child (
              id           uuid PRIMARY KEY DEFAULT gen_random_uuid(),
              person_id    uuid NOT NULL REFERENCES tempo.person(id),
              birth_month  date NOT NULL CHECK (extract(day FROM birth_month) = 1),
              created_at   timestamptz(0) NOT NULL DEFAULT now(),
              created_by   uuid REFERENCES tempo.person(id),
              removed_at   timestamptz(0),
              removed_by   uuid REFERENCES tempo.person(id)
            )
            SQL);
        $this->addSql('CREATE INDEX person_child_person ON tempo.person_child (person_id) WHERE removed_at IS NULL');
        $this->addSql("COMMENT ON TABLE tempo.person_child IS 'Children for child sick days: only month and year of birth (always the 1st), no name'");
        $this->addSql("CREATE TRIGGER audit AFTER INSERT OR UPDATE OR DELETE ON tempo.person_child FOR EACH ROW EXECUTE FUNCTION audit.record('business')");
        $this->addSql('ALTER TABLE tempo.person_child ENABLE ROW LEVEL SECURITY');
        $this->addSql("CREATE POLICY person_child_read ON tempo.person_child FOR SELECT TO tempo_app USING (person_id = tempo.current_person_id() OR tempo.has_permission('staff.manage') OR tempo.has_permission('payroll.hours'))");
        $this->addSql("CREATE POLICY person_child_insert ON tempo.person_child FOR INSERT TO tempo_app WITH CHECK (tempo.has_permission('staff.manage'))");
        $this->addSql("CREATE POLICY person_child_update ON tempo.person_child FOR UPDATE TO tempo_app USING (tempo.has_permission('staff.manage')) WITH CHECK (tempo.has_permission('staff.manage'))");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE tempo.person_child');
        $this->addSql('ALTER TABLE tempo.person_working_time DROP COLUMN employment_type');
        $this->addSql('ALTER TABLE tempo.person DROP COLUMN sick_note_day_one');
    }
}
