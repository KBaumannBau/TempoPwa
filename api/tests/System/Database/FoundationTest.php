<?php

declare(strict_types=1);

namespace App\Tests\System\Database;

use App\System\Infrastructure\Database\Channel;
use App\System\Infrastructure\Database\DatabaseSession;
use App\Tests\DatabaseValues;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Database foundation (docs/database/foundation.md): role tempo_app, context settings, audit log, RLS.
 * Needs the migrated test database: bin/console doctrine:migrations:migrate --env=test
 */
final class FoundationTest extends KernelTestCase
{
    use DatabaseValues;

    private const WORKER = '00000000-0000-4000-8000-000000001001';
    private const PAYROLL = '00000000-0000-4000-8000-000000001017';
    private const ADMIN = '00000000-0000-4000-8000-000000001023';

    private Connection $db;
    private DatabaseSession $session;
    private int $before;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->db = self::getContainer()->get(Connection::class);
        $this->session = self::getContainer()->get(DatabaseSession::class);
        $this->db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.account, tempo.person_role, tempo.person CASCADE');
        foreach ([self::WORKER => 'skilled_worker', self::PAYROLL => 'payroll', self::ADMIN => 'admin'] as $id => $role) {
            $this->db->insert('tempo.person', ['id' => $id, 'first_name' => 'Test', 'last_name' => $role]);
            $this->db->insert('tempo.person_role', ['person_id' => $id, 'role' => $role]);
        }
        $this->before = self::integer($this->db->fetchOne('SELECT coalesce(max(id), 0) FROM audit.entry'));
    }

    protected function tearDown(): void
    {
        $this->session->clear();
        parent::tearDown();
    }

    public function testRequestRunsAsAppRoleWithPersonRoleAndChannel(): void
    {
        $this->session->activate(Channel::Office);
        $this->session->identify(self::PAYROLL, Channel::Office);

        self::assertSame('tempo_app', $this->db->fetchOne('SELECT current_user'));
        self::assertSame(self::PAYROLL, $this->db->fetchOne('SELECT tempo.current_person_id()::text'));
        self::assertSame('payroll', $this->db->fetchOne("SELECT current_setting('app.role')"));
        self::assertSame('office', $this->db->fetchOne("SELECT current_setting('app.channel')"));

        $this->session->clear();
        self::assertNotSame('tempo_app', $this->db->fetchOne('SELECT current_user'));
        self::assertNull($this->db->fetchOne('SELECT tempo.current_person_id()'));
    }

    public function testTodayIsTheGermanDay(): void
    {
        self::assertSame('Europe/Berlin', $this->db->fetchOne('SHOW TIME ZONE'));
        $berlin = new \DateTimeImmutable('now', new \DateTimeZone('Europe/Berlin'));
        self::assertSame($berlin->format('Y-m-d'), $this->db->fetchOne('SELECT current_date::text'));
        // A moment just after midnight in Germany (still the day before in UTC) belongs to the German day
        self::assertSame('2026-12-12', $this->db->fetchOne("SELECT ('2026-12-11 23:30:00+00'::timestamptz)::date::text"));
    }

    public function testContextIsAppliedToAConnectionOpenedLater(): void
    {
        $this->db->close();
        $this->session->activate(Channel::Mobile);
        $this->session->identify(self::WORKER, Channel::Mobile);

        self::assertFalse($this->db->isConnected());
        self::assertSame('tempo_app', $this->db->fetchOne('SELECT current_user'));
        self::assertSame(self::WORKER, $this->db->fetchOne('SELECT tempo.current_person_id()::text'));
    }

    public function testChangesAreAuditedWithWhoWhatAndWhy(): void
    {
        $this->session->activate(Channel::Office);
        $this->session->identify(self::PAYROLL, Channel::Office);
        $this->session->withReason('Tippfehler im Namen', fn () => $this->db->update('tempo.person', ['last_name' => 'Maurer'], ['id' => self::WORKER]));
        $this->session->clear();

        $entry = $this->db->fetchAssociative('SELECT * FROM audit.entry WHERE id > ? AND table_name = ? ORDER BY id DESC LIMIT 1', [$this->before, 'person']);
        self::assertIsArray($entry);
        self::assertSame('UPDATE', $entry['action']);
        self::assertSame('business', $entry['kind']);
        self::assertSame(self::PAYROLL, $entry['person_id']);
        self::assertSame('payroll', $entry['role']);
        self::assertSame('office', $entry['channel']);
        self::assertSame(self::WORKER, $entry['record_id']);
        self::assertSame('Tippfehler im Namen', $entry['reason']);
        self::assertSame('skilled_worker', self::jsonColumn($entry['old_values'])['last_name']);
        self::assertSame('Maurer', self::jsonColumn($entry['new_values'])['last_name']);
    }

    public function testSecretHashesAreMaskedAndIgnoredColumnsAreNotLogged(): void
    {
        $this->db->insert('tempo.account', ['person_id' => self::WORKER, 'username' => '1001', 'password_hash' => 'geheim']);
        $this->db->update('tempo.account', ['password_hash' => 'neu'], ['person_id' => self::WORKER]);
        $this->db->insert('tempo.device', ['id' => 'aaaaaaaa-0000-4000-8000-000000000001', 'person_id' => self::WORKER, 'label' => 'Handy', 'key_hash' => 'x']);
        $this->db->update('tempo.device', ['last_seen_at' => '2026-12-11 08:00:00+00'], ['id' => 'aaaaaaaa-0000-4000-8000-000000000001']);

        $entries = $this->db->fetchAllAssociative("SELECT * FROM audit.entry WHERE id > ? AND table_name IN ('account', 'device') ORDER BY id", [$this->before]);
        self::assertSame(['INSERT', 'UPDATE', 'INSERT'], array_column($entries, 'action'), 'last_seen_at alone is not logged');
        self::assertSame('technical', $entries[1]['kind']);
        self::assertSame(self::WORKER, $entries[1]['record_id']);
        self::assertSame('***', self::jsonColumn($entries[1]['old_values'])['password_hash']);
        self::assertSame('*** (changed)', self::jsonColumn($entries[1]['new_values'])['password_hash']);
        self::assertStringNotContainsString('geheim', (string) json_encode(self::jsonColumn($entries[0]['new_values'])));
    }

    public function testAuditLogIsAppendOnlyAndChained(): void
    {
        $last = $this->db->fetchAllAssociative('SELECT id, previous_hash, hash FROM audit.entry ORDER BY id DESC LIMIT 2');
        self::assertCount(2, $last);
        self::assertSame(self::bytes($last[1]['hash']), self::bytes($last[0]['previous_hash']));

        foreach (['UPDATE audit.entry SET reason = ? WHERE id = ?', 'DELETE FROM audit.entry WHERE id = ?'] as $sql) {
            try {
                $this->db->executeStatement($sql, str_starts_with($sql, 'UPDATE') ? ['x', $last[0]['id']] : [$last[0]['id']]);
                self::fail('Changing the audit log must fail, even for the owner: '.$sql);
            } catch (DriverException $e) {
                self::assertStringContainsString('append only', $e->getMessage());
            }
        }
    }

    public function testAppCannotDeleteOrWriteTheAuditLog(): void
    {
        $this->session->activate(Channel::Office);
        $this->session->identify(self::ADMIN, Channel::Office);

        foreach (["DELETE FROM tempo.person WHERE id = '".self::WORKER."'", "INSERT INTO audit.entry (kind, action, table_name) VALUES ('business', 'INSERT', 'x')"] as $sql) {
            try {
                $this->db->executeStatement($sql);
                self::fail('tempo_app must not run: '.$sql);
            } catch (DriverException $e) {
                self::assertStringContainsString('permission denied', $e->getMessage());
            }
        }
    }

    public function testAuditLogIsReadOnlyForLeadershipPayrollAndAdminTechnical(): void
    {
        $this->db->update('tempo.person', ['job_title' => 'Maurer'], ['id' => self::WORKER]); // business
        $this->db->update('tempo.person_role', ['granted_at' => '2026-12-01 00:00:00+00'], ['person_id' => self::WORKER]); // technical

        $kinds = function (string $personId): array {
            $this->session->activate(Channel::Office);
            $this->session->identify($personId, Channel::Office);
            $kinds = $this->db->fetchFirstColumn('SELECT DISTINCT kind FROM audit.entry WHERE id > ? ORDER BY kind', [$this->before]);
            $this->session->clear();

            return $kinds;
        };

        self::assertSame([], $kinds(self::WORKER));
        self::assertSame(['business', 'technical'], $kinds(self::PAYROLL));
        self::assertSame(['technical'], $kinds(self::ADMIN));
    }
}
