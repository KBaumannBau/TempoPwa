<?php

declare(strict_types=1);

namespace App\Tests\Authorization;

use App\Authorization\Domain\DefaultRights;
use App\Authorization\Domain\Permission;
use App\Authorization\Domain\RoleRights;
use App\Authorization\Domain\Scope;
use App\Authorization\Infrastructure\Doctrine\DbalRoleRights;
use App\System\Infrastructure\Database\Channel;
use App\System\Infrastructure\Database\DatabaseSession;
use App\Tests\DatabaseValues;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * tempo.role_permission: start values equal DefaultRights, the admin changes them (audited), nobody else.
 * Needs the migrated test database.
 */
final class RolePermissionTableTest extends KernelTestCase
{
    use DatabaseValues;

    private const PAYROLL = '00000000-0000-4000-8000-000000001017';
    private const ADMIN = '00000000-0000-4000-8000-000000001023';

    private Connection $db;
    private DatabaseSession $session;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->db = self::getContainer()->get(Connection::class);
        $this->session = self::getContainer()->get(DatabaseSession::class);
        $this->db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.account, tempo.person_role, tempo.person CASCADE');
        foreach ([self::PAYROLL => 'payroll', self::ADMIN => 'admin'] as $id => $role) {
            $this->db->insert('tempo.person', ['id' => $id, 'first_name' => 'Test', 'last_name' => $role]);
            $this->db->insert('tempo.person_role', ['person_id' => $id, 'role' => $role]);
        }
    }

    protected function tearDown(): void
    {
        $this->session->clear();
        $this->db->executeStatement("UPDATE tempo.role_permission SET scope = 'none' WHERE role = 'accounting' AND permission = 'payroll.hours'");
        parent::tearDown();
    }

    public function testStartValuesEqualTheDefaultsForEveryRoleAndPermission(): void
    {
        $rights = self::getContainer()->get(RoleRights::class);
        $roles = array_map(self::text(...), $this->db->fetchFirstColumn('SELECT key FROM tempo.role ORDER BY key'));

        foreach ($roles as $role) {
            foreach (Permission::cases() as $permission) {
                self::assertSame(DefaultRights::of($role, $permission), $rights->scope($role, $permission), "$role / {$permission->value}");
            }
        }
        self::assertSame(\count($roles) * \count(Permission::cases()), self::integer($this->db->fetchOne('SELECT count(*) FROM tempo.role_permission')));
    }

    public function testAdminChangesARightAndItIsAudited(): void
    {
        $before = self::integer($this->db->fetchOne('SELECT coalesce(max(id), 0) FROM audit.entry'));
        $this->session->activate(Channel::Office);
        $this->session->identify(self::ADMIN, Channel::Office);
        $changed = $this->db->executeStatement("UPDATE tempo.role_permission SET scope = 'all' WHERE role = 'accounting' AND permission = 'payroll.hours'");
        $this->session->clear();

        self::assertSame(1, $changed);
        $rights = self::getContainer()->get(DbalRoleRights::class);
        $rights->reset();
        self::assertSame(Scope::All, $rights->scope('accounting', Permission::PayrollHours));
        self::assertSame('technical', $this->db->fetchOne("SELECT kind FROM audit.entry WHERE id > ? AND table_name = 'role_permission'", [$before]));
    }

    public function testOthersCannotChangeOrAddRights(): void
    {
        $this->session->activate(Channel::Office);
        $this->session->identify(self::PAYROLL, Channel::Office);

        self::assertSame(0, $this->db->executeStatement("UPDATE tempo.role_permission SET scope = 'all' WHERE role = 'accounting' AND permission = 'payroll.hours'"), 'RLS hides the rows from the update');

        $this->expectException(DriverException::class);
        $this->db->insert('tempo.role_permission', ['role' => 'helper', 'permission' => 'new.right', 'scope' => 'all']);
    }
}
