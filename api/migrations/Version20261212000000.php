<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Users and roles in the office (tempo-6di.4, tempo-84h): the admin may end office sessions (access locked, second
 * factor reset).
 */
final class Version20261212000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Access: office sessions can be revoked by the admin';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE tempo.office_session DROP CONSTRAINT office_session_end_reason_check');
        $this->addSql("ALTER TABLE tempo.office_session ADD CONSTRAINT office_session_end_reason_check CHECK (end_reason IN ('signed_out', 'idle', 'expired', 'revoked'))");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE tempo.office_session SET end_reason = 'signed_out' WHERE end_reason = 'revoked'");
        $this->addSql('ALTER TABLE tempo.office_session DROP CONSTRAINT office_session_end_reason_check');
        $this->addSql("ALTER TABLE tempo.office_session ADD CONSTRAINT office_session_end_reason_check CHECK (end_reason IN ('signed_out', 'idle', 'expired'))");
    }
}
