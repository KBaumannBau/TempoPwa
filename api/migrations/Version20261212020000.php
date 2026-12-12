<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Sites in the office (tempo-6di.6): an assignment to a site that has not begun is cancelled by ending it the day
 * before its start (nothing is deleted). Before, valid_to had to be on or after valid_from.
 */
final class Version20261212020000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'person_site_role: valid_to may be the day before valid_from (cancelled)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tempo.person_site_role DROP CONSTRAINT person_site_role_check');
        $this->addSql("ALTER TABLE tempo.person_site_role ADD CONSTRAINT person_site_role_check CHECK (valid_to IS NULL OR valid_to >= valid_from - 1)");
        $this->addSql("COMMENT ON COLUMN tempo.person_site_role.valid_to IS 'Last day in the role; the day before valid_from = cancelled before it began'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tempo.person_site_role DROP CONSTRAINT person_site_role_check');
        $this->addSql('ALTER TABLE tempo.person_site_role ADD CONSTRAINT person_site_role_check CHECK (valid_to IS NULL OR valid_to >= valid_from)');
    }
}
