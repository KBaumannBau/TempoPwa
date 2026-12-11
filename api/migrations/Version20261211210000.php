<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Office sessions (ADR 0005): sign-in at an office computer, separate from the phone (tempo.device).
 *
 * Deviation from TempoVibe docs/datenbankschema.sql: the schema has no session table, because the demo signed in
 * the PC like a phone. Signing in at the office must not sign out the phone (one active device per person), and the
 * office needs a short session (30 minutes idle, 10 hours at most). Several sessions per person are allowed.
 */
final class Version20261211210000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Access: office_session';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE tempo.office_session (
              id               uuid PRIMARY KEY,
              person_id        uuid NOT NULL REFERENCES tempo.person(id),
              key_hash         text NOT NULL,
              started_at       timestamptz(0) NOT NULL DEFAULT now(),
              last_activity_at timestamptz(0) NOT NULL DEFAULT now(),
              expires_at       timestamptz(0) NOT NULL,
              ended_at         timestamptz(0),
              end_reason       text CHECK (end_reason IN ('signed_out', 'idle', 'expired')),
              CHECK ((ended_at IS NULL) = (end_reason IS NULL))
            )
            SQL);
        $this->addSql('CREATE INDEX office_session_open_per_person ON tempo.office_session (person_id) WHERE ended_at IS NULL');
        $this->addSql("COMMENT ON COLUMN tempo.office_session.key_hash IS 'SHA-256 of the random session secret; the secret lives only in the HttpOnly cookie tempo_office'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE tempo.office_session');
    }
}
