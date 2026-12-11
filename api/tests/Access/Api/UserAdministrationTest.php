<?php

declare(strict_types=1);

namespace App\Tests\Access\Api;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Access\Application\UnitOfWork;
use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\Language;
use App\Access\Domain\PasswordHasher;
use App\Access\Domain\Username;
use Doctrine\DBAL\Connection;

/** "Benutzer und Rollen" in the office (tempo-6di.4) and resetting the second factor (tempo-84h). */
final class UserAdministrationTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;
    private const ADMIN = '00000000-0000-4000-8000-000000001023';
    private const PAYROLL = '00000000-0000-4000-8000-000000001019';
    private const WORKER = '00000000-0000-4000-8000-000000001001';
    private const PASSWORD = 'Baustelle-2026';
    private const JSON = ['Accept' => 'application/json'];

    private Client $client;
    private Connection $db;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $this->db = $container->get(Connection::class);
        $this->db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.second_factor, tempo.recovery_code, tempo.account, tempo.person_role, tempo.person CASCADE');
        OfficeSignIn::reset();
        foreach ([[self::ADMIN, '1023', 'Petra', 'Lang', 'admin', 'petra.lang@k-baumann.example'], [self::PAYROLL, '1019', 'Anna', 'Weber', 'payroll', 'anna.weber@k-baumann.example'], [self::WORKER, '1001', 'Jonas', 'Becker', 'skilled_worker', null]] as [$id, $number, $first, $last, $role, $email]) {
            $this->db->insert('tempo.person', ['id' => $id, 'personnel_number' => $number, 'first_name' => $first, 'last_name' => $last, 'employment_type' => 'salaried']);
            $this->db->insert('tempo.person_role', ['person_id' => $id, 'role' => $role, 'valid_from' => '2026-01-01']);
            $account = Account::invite($id, Username::fromString($number), Language::German, new \DateTimeImmutable(), $email);
            $account->completeRegistration($container->get(PasswordHasher::class)->hash(self::PASSWORD), Language::German, new \DateTimeImmutable());
            $container->get(AccountRepository::class)->add($account);
        }
        $container->get(UnitOfWork::class)->commit();
    }

    protected function tearDown(): void
    {
        // The rights table is not truncated between tests: put back what a test changed
        $this->db->executeStatement("UPDATE tempo.role_permission SET scope = 'own_sites' WHERE role = 'site_manager' AND permission = 'costs.view'");
        parent::tearDown();
    }

    public function testOnlyTheAdminSeesUsers(): void
    {
        $this->client->request('GET', '/api/office/users', ['headers' => self::JSON]);
        self::assertResponseStatusCodeSame(401);

        OfficeSignIn::signIn($this->client, $this->db, '1019', self::PASSWORD);
        $this->client->request('GET', '/api/office/users', ['headers' => self::JSON]);
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/api/office/rights', ['headers' => self::JSON]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testListCreateAndChangeRole(): void
    {
        $this->signInAdmin();
        $users = $this->client->request('GET', '/api/office/users', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame(['Becker', 'Lang', 'Weber'], array_column($users, 'lastName'));
        self::assertSame('admin', $users[1]['role']);
        self::assertTrue($users[1]['secondFactor']);
        self::assertSame('active', $users[0]['accessStatus']);

        $created = $this->client->request('POST', '/api/office/users', ['headers' => self::JSON, 'json' => [
            'personnelNumber' => '1050', 'firstName' => 'Lukas', 'lastName' => 'Brandt', 'email' => 'Lukas.Brandt@k-baumann.example', 'role' => 'helper',
        ]])->toArray();
        self::assertResponseStatusCodeSame(201);
        self::assertSame('invited', $created['accessStatus']);
        self::assertSame('lukas.brandt@k-baumann.example', $created['email']);
        $id = $created['id'];
        self::assertIsString($id);

        $this->client->request('POST', '/api/office/users', ['headers' => self::JSON, 'json' => ['personnelNumber' => '1050', 'firstName' => 'X', 'lastName' => 'Y', 'role' => 'helper']]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('personnel_number_taken', $this->client->getResponse()?->toArray(false)['code']);

        $changed = $this->client->request('POST', "/api/office/users/$id/role", ['headers' => self::JSON, 'json' => ['role' => 'skilled_worker']])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame('skilled_worker', $changed['role']);
        // Given and changed today: the role of today is the only one in force, nothing was deleted
        self::assertSame(['skilled_worker'], $this->db->fetchFirstColumn('SELECT role FROM tempo.roles_of(:id) AS role', ['id' => $id]));
        self::assertSame(2, $this->number('SELECT count(*) FROM tempo.person_role WHERE person_id = :id', ['id' => $id]));

        $this->client->request('POST', '/api/office/users/'.self::WORKER.'/role', ['headers' => self::JSON, 'json' => ['role' => 'site_foreman']]);
        self::assertSame(['site_foreman'], $this->db->fetchFirstColumn('SELECT role FROM tempo.roles_of(:id) AS role', ['id' => self::WORKER]));
        self::assertNotNull($this->db->fetchOne("SELECT valid_to FROM tempo.person_role WHERE person_id = :id AND role = 'skilled_worker'", ['id' => self::WORKER]));

        $this->client->request('POST', "/api/office/users/$id/role", ['headers' => self::JSON, 'json' => ['role' => 'subcontractor_worker']]);
        self::assertResponseStatusCodeSame(422);
        $this->client->request('POST', '/api/office/users/'.self::ADMIN.'/role', ['headers' => self::JSON, 'json' => ['role' => 'payroll']]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('own_account', $this->client->getResponse()?->toArray(false)['code']);
    }

    public function testLockSignsOutAndUnlock(): void
    {
        OfficeSignIn::signIn($this->client, $this->db, '1019', self::PASSWORD);
        $this->client->getKernelBrowser()->getCookieJar()->clear();
        $this->signInAdmin();

        $locked = $this->client->request('POST', '/api/office/users/'.self::PAYROLL.'/lock', ['headers' => self::JSON])->toArray();
        self::assertSame('locked', $locked['accessStatus']);
        self::assertSame(['revoked'], $this->db->fetchFirstColumn('SELECT end_reason FROM tempo.office_session WHERE person_id = :id', ['id' => self::PAYROLL]));

        $this->client->request('POST', '/api/office/users/'.self::PAYROLL.'/letter', ['headers' => self::JSON]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('account_locked', $this->client->getResponse()?->toArray(false)['code']);
        $this->client->request('POST', '/api/office/users/'.self::ADMIN.'/lock', ['headers' => self::JSON]);
        self::assertResponseStatusCodeSame(409);

        $unlocked = $this->client->request('POST', '/api/office/users/'.self::PAYROLL.'/unlock', ['headers' => self::JSON])->toArray();
        self::assertSame('active', $unlocked['accessStatus']);
    }

    public function testLetterAndSecondFactorReset(): void
    {
        OfficeSignIn::signIn($this->client, $this->db, '1019', self::PASSWORD);
        $this->client->getKernelBrowser()->getCookieJar()->clear();
        $this->signInAdmin();

        $reset = $this->client->request('POST', '/api/office/users/'.self::PAYROLL.'/second-factor/reset', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertFalse($reset['secondFactor']);
        self::assertSame(0, $this->number('SELECT count(*) FROM tempo.recovery_code WHERE person_id = :id AND used_at IS NULL AND revoked_at IS NULL', ['id' => self::PAYROLL]));
        self::assertSame(['revoked'], $this->db->fetchFirstColumn('SELECT end_reason FROM tempo.office_session WHERE person_id = :id', ['id' => self::PAYROLL]));

        $letter = $this->client->request('POST', '/api/office/users/'.self::WORKER.'/letter', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame('1001', $letter['username']);
        self::assertMatchesRegularExpression('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', (string) $letter['oneTimePassword']);
        $worker = $this->client->request('GET', '/api/office/users/'.self::WORKER, ['headers' => self::JSON])->toArray();
        self::assertSame('invited', $worker['accessStatus']);

        $log = $this->client->request('GET', '/api/office/technical-log?limit=50', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        $tables = array_column($log, 'table');
        self::assertContains('second_factor', $tables);
        self::assertContains('invitation', $tables);
        foreach ($log as $entry) {
            foreach ($entry['changes'] as $change) {
                if (str_ends_with($change['field'], '_hash') || str_ends_with($change['field'], '_secret')) {
                    self::assertTrue($change['new'] === null || str_starts_with($change['new'], '***'), $change['field'].' is masked');
                }
            }
        }
        $removed = array_values(array_filter($log, static fn (array $e): bool => $e['table'] === 'second_factor' && $e['action'] === 'UPDATE' && $e['subject'] === 'Anna Weber'));
        self::assertNotEmpty($removed);
        self::assertSame('Petra Lang', $removed[0]['actor']);
    }

    public function testRightsMatrix(): void
    {
        $this->signInAdmin();
        $matrix = $this->client->request('GET', '/api/office/rights', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame('management', $matrix['roles'][0]['key']);
        $costs = array_values(array_filter($matrix['permissions'], static fn (array $p): bool => $p['key'] === 'costs.view'))[0];
        self::assertSame('own_sites', $costs['scopes']['site_manager']);

        $start = $this->number('SELECT coalesce(max(id), 0) FROM audit.entry');
        $changed = $this->client->request('POST', '/api/office/rights', ['headers' => self::JSON, 'json' => ['role' => 'site_manager', 'permission' => 'costs.view', 'scope' => 'all']])->toArray();
        self::assertResponseStatusCodeSame(200);
        $costs = array_values(array_filter($changed['permissions'], static fn (array $p): bool => $p['key'] === 'costs.view'))[0];
        self::assertSame('all', $costs['scopes']['site_manager']);
        self::assertSame(1, $this->number("SELECT count(*) FROM audit.entry WHERE table_name = 'role_permission' AND record_id = 'site_manager' AND new_values->>'scope' = 'all' AND id > :start", ['start' => $start]));

        $this->client->request('POST', '/api/office/rights', ['headers' => self::JSON, 'json' => ['role' => 'admin', 'permission' => 'office.admin', 'scope' => 'none']]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('admin_lockout', $this->client->getResponse()?->toArray(false)['code']);
        $this->client->request('POST', '/api/office/rights', ['headers' => self::JSON, 'json' => ['role' => 'admin', 'permission' => 'nope', 'scope' => 'all']]);
        self::assertResponseStatusCodeSame(422);
    }

    /** @param array<string, string|int> $params */
    private function number(string $sql, array $params = []): int
    {
        $value = $this->db->fetchOne($sql, $params);
        self::assertIsNumeric($value);

        return (int) $value;
    }

    private function signInAdmin(): void
    {
        OfficeSignIn::signIn($this->client, $this->db, '1023', self::PASSWORD);
        self::assertResponseStatusCodeSame(200);
    }
}
