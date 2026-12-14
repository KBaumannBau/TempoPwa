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

/** Overview of the site foreman and the site manager in the office (tempo-pl6.11). */
final class OverviewTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;
    private const SITE_MANAGER = '00000000-0000-4000-8000-000000001017';
    private const SITE_FOREMAN = '00000000-0000-4000-8000-000000001002';
    private const SITE_FOREMAN_2 = '00000000-0000-4000-8000-000000001004';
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
        $people = [[self::SITE_MANAGER, '1017', 'Willibald', 'Bürger', 'site_manager'], [self::SITE_FOREMAN, '1002', 'Martin', 'Keller', 'site_foreman'], [self::SITE_FOREMAN_2, '1004', 'Josef', 'Huber', 'site_foreman']];
        foreach ($people as [$id, $number, $first, $last, $role]) {
            $this->db->insert('tempo.person', ['id' => $id, 'personnel_number' => $number, 'first_name' => $first, 'last_name' => $last, 'employment_type' => 'salaried']);
            $this->db->insert('tempo.person_role', ['person_id' => $id, 'role' => $role, 'valid_from' => '2020-01-01']);
            $account = Account::invite($id, Username::fromString($number), Language::German, new \DateTimeImmutable());
            $account->completeRegistration($container->get(PasswordHasher::class)->hash(self::PASSWORD), Language::German, new \DateTimeImmutable());
            $container->get(AccountRepository::class)->add($account);
        }
        $container->get(UnitOfWork::class)->commit();

        $yesterday = (new \DateTimeImmutable('yesterday'))->format('Y-m-d');
        $this->site('2417', 1200.0, null, [[self::SITE_MANAGER, 'site_manager', null], [self::SITE_FOREMAN, 'site_foreman', null]]);
        $this->site('2420', null, null, [[self::SITE_MANAGER, 'site_manager', null], [self::SITE_FOREMAN_2, 'site_foreman', null]]);
        $this->site('2390', 800.0, 'now()', [[self::SITE_MANAGER, 'site_manager', null], [self::SITE_FOREMAN, 'site_foreman', null]]);
        $this->site('2401', null, null, [[self::SITE_FOREMAN_2, 'site_manager', null], [self::SITE_FOREMAN, 'site_foreman', $yesterday]]);
    }

    public function testSiteForemanSeesHisActiveSites(): void
    {
        OfficeSignIn::signIn($this->client, $this->db, '1002', self::PASSWORD);
        $overview = $this->client->request('GET', '/api/office/site-foreman/overview', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame((new \DateTimeImmutable('now', new \DateTimeZone('Europe/Berlin')))->format('Y-m-d'), $overview['today']);
        self::assertSame(['2417'], array_column($overview['sites'], 'costCenter'));
        self::assertEqualsWithDelta(1200.0, $overview['sites'][0]['plannedHours'], 0.001);
        self::assertSame('Bürger', $overview['sites'][0]['siteManager']['lastName']);
        self::assertSame('Keller', $overview['sites'][0]['siteForeman']['lastName']);

        $this->client->request('GET', '/api/office/site-manager/overview', ['headers' => self::JSON]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testSiteManagerSeesHisActiveSites(): void
    {
        OfficeSignIn::signIn($this->client, $this->db, '1017', self::PASSWORD);
        $overview = $this->client->request('GET', '/api/office/site-manager/overview', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame(['2420', '2417'], array_column($overview['sites'], 'costCenter'));
        self::assertNull($overview['sites'][0]['plannedHours']);
        self::assertSame('Huber', $overview['sites'][0]['siteForeman']['lastName']);

        $this->client->request('GET', '/api/office/site-foreman/overview', ['headers' => self::JSON]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testOnlySignedIn(): void
    {
        $this->client->request('GET', '/api/office/site-foreman/overview', ['headers' => self::JSON]);
        self::assertResponseStatusCodeSame(401);
    }

    /** @param list<array{0: string, 1: string, 2: ?string}> $roles person, role on the site, valid to */
    private function site(string $costCenter, ?float $plannedHours, ?string $archivedAt, array $roles): void
    {
        $id = $this->db->fetchOne(
            'INSERT INTO tempo.site (cost_center, street, postal_code_city, planned_hours, archived_at) VALUES (:cc, :street, :city, :hours, '.($archivedAt ?? 'NULL').') RETURNING id',
            ['cc' => $costCenter, 'street' => 'Hauptstraße 1', 'city' => '84028 Landshut', 'hours' => $plannedHours],
        );
        foreach ($roles as [$person, $role, $validTo]) {
            $this->db->insert('tempo.person_site_role', ['person_id' => $person, 'site_id' => $id, 'role' => $role, 'valid_from' => '2026-01-01', 'valid_to' => $validTo]);
        }
    }
}
