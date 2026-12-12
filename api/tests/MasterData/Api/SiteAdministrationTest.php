<?php

declare(strict_types=1);

namespace App\Tests\MasterData\Api;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Access\Application\UnitOfWork;
use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\Language;
use App\Access\Domain\PasswordHasher;
use App\Access\Domain\Username;
use App\Tests\Access\Api\OfficeSignIn;
use Doctrine\DBAL\Connection;

/** Sites in the office (tempo-6di.6). */
final class SiteAdministrationTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;
    private const PURCHASING = '00000000-0000-4000-8000-000000001021';
    private const SITE_MANAGER = '00000000-0000-4000-8000-000000001017';
    private const SITE_MANAGER_2 = '00000000-0000-4000-8000-000000001022';
    private const SITE_FOREMAN = '00000000-0000-4000-8000-000000001002';
    private const FOREMAN = '00000000-0000-4000-8000-000000001003';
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
        $this->db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.second_factor, tempo.recovery_code, tempo.account, tempo.person_role, tempo.person_site_role, tempo.site, tempo.person CASCADE');
        OfficeSignIn::reset();
        $people = [
            [self::PURCHASING, '1021', 'Sabine', 'Roth', 'purchasing'], [self::SITE_MANAGER, '1017', 'Willibald', 'Bürger', 'site_manager'],
            [self::SITE_MANAGER_2, '1022', 'Klaus', 'Fuchs', 'site_manager'], [self::SITE_FOREMAN, '1002', 'Martin', 'Keller', 'site_foreman'],
            [self::FOREMAN, '1003', 'Markus', 'Kern', 'foreman'], [self::WORKER, '1001', 'Stefan', 'Brandl', 'skilled_worker'],
        ];
        foreach ($people as [$id, $number, $first, $last, $role]) {
            $this->db->insert('tempo.person', ['id' => $id, 'personnel_number' => $number, 'first_name' => $first, 'last_name' => $last, 'employment_type' => 'salaried']);
            $this->db->insert('tempo.person_role', ['person_id' => $id, 'role' => $role, 'valid_from' => '2020-01-01']);
        }
        $account = Account::invite(self::PURCHASING, Username::fromString('1021'), Language::German, new \DateTimeImmutable());
        $account->completeRegistration($container->get(PasswordHasher::class)->hash(self::PASSWORD), Language::German, new \DateTimeImmutable());
        $container->get(AccountRepository::class)->add($account);
        $container->get(UnitOfWork::class)->commit();
        OfficeSignIn::signIn($this->client, $this->db, '1021', self::PASSWORD);
    }

    public function testCreateAssignArchiveAndRestore(): void
    {
        $people = $this->client->request('GET', '/api/office/sites-people', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame(['Bürger', 'Fuchs'], array_column($people['siteManagers'], 'lastName'));
        self::assertSame(['Keller', 'Kern'], array_column($people['siteForemen'], 'lastName'));

        $site = $this->create(['siteForemanId' => self::FOREMAN]);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('84028 Landshut', $site['postalCodeCity']);
        self::assertIsArray($site['siteManager']);
        self::assertIsArray($site['siteForeman']);
        self::assertSame('Bürger', $site['siteManager']['lastName']);
        self::assertSame('foreman', $site['siteForeman']['role']);
        $id = $site['id'];
        self::assertIsString($id);

        $this->create();
        self::assertResponseStatusCodeSame(409);
        self::assertSame('cost_center_taken', $this->client->getResponse()?->toArray(false)['code']);
        $this->create(['costCenter' => '2418', 'siteManagerId' => self::WORKER]);
        self::assertResponseStatusCodeSame(422);

        // A change on the day the assignment began cancels it (valid_to the day before), nothing is deleted
        $site = $this->client->request('POST', "/api/office/sites/$id/site-manager", ['headers' => self::JSON, 'json' => ['personId' => self::SITE_MANAGER_2]])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame('Fuchs', $site['siteManager']['lastName']);
        $site = $this->client->request('POST', "/api/office/sites/$id/site-foreman", ['headers' => self::JSON, 'json' => ['personId' => null]])->toArray();
        self::assertArrayNotHasKey('siteForeman', array_filter($site, static fn (mixed $v): bool => $v !== null));
        self::assertSame(3, $this->number('SELECT count(*) FROM tempo.person_site_role WHERE site_id = :id', ['id' => $id]));
        self::assertSame(2, $this->number('SELECT count(*) FROM tempo.person_site_role WHERE site_id = :id AND valid_to < valid_from', ['id' => $id]));
        $this->client->request('POST', "/api/office/sites/$id/site-manager", ['headers' => self::JSON, 'json' => ['personId' => null]]);
        self::assertResponseStatusCodeSame(422);

        $this->client->request('POST', "/api/office/sites/$id/archive", ['headers' => self::JSON]);
        self::assertResponseStatusCodeSame(200);
        self::assertSame([], $this->client->request('GET', '/api/office/sites', ['headers' => self::JSON])->toArray());
        self::assertSame(['2417'], array_column($this->client->request('GET', '/api/office/sites/archive', ['headers' => self::JSON])->toArray(), 'costCenter'));
        $this->create();
        self::assertSame('cost_center_archived', $this->client->getResponse()?->toArray(false)['code']);

        $site = $this->client->request('POST', "/api/office/sites/$id/restore", ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertArrayNotHasKey('archivedAt', array_filter($site, static fn (mixed $v): bool => $v !== null));
    }

    public function testOnlyWithTheRight(): void
    {
        $this->db->executeStatement("UPDATE tempo.role_permission SET scope = 'none' WHERE role = 'purchasing' AND permission = 'sites.manage'");
        try {
            $this->client->request('GET', '/api/office/sites', ['headers' => self::JSON]);
            self::assertResponseStatusCodeSame(403);
            $this->create();
            self::assertResponseStatusCodeSame(403);
        } finally {
            $this->db->executeStatement("UPDATE tempo.role_permission SET scope = 'all' WHERE role = 'purchasing' AND permission = 'sites.manage'");
        }
    }

    /**
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed>
     */
    private function create(array $changes = []): array
    {
        return $this->client->request('POST', '/api/office/sites', ['headers' => self::JSON, 'json' => $changes + [
            'costCenter' => '2417', 'street' => 'Isargestade 12', 'postalCode' => '84028', 'city' => 'Landshut',
            'description' => 'Neubau Mehrfamilienhaus', 'locationCheck' => true, 'siteManagerId' => self::SITE_MANAGER,
        ]])->toArray(false);
    }

    /** @param array<string, string> $params */
    private function number(string $sql, array $params = []): int
    {
        $value = $this->db->fetchOne($sql, $params);
        self::assertIsNumeric($value);

        return (int) $value;
    }
}
