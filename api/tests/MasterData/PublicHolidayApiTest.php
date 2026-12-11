<?php

declare(strict_types=1);

namespace App\Tests\MasterData;

use ApiPlatform\Test\ApiTestCase;
use App\Access\Application\UnitOfWork;
use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\Language;
use App\Access\Domain\PasswordHasher;
use App\Access\Domain\Username;
use Doctrine\DBAL\Connection;

final class PublicHolidayApiTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;
    private const PERSON = '00000000-0000-4000-8000-000000001019';

    public function testNeedsSignIn(): void
    {
        static::createClient()->request('GET', '/api/office/public-holidays?year=2026', ['headers' => ['Accept' => 'application/json']]);
        self::assertResponseStatusCodeSame(401);
    }

    public function testListsTheYearInTheOffice(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $db = $container->get(Connection::class);
        $db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.account, tempo.person_role, tempo.person CASCADE');
        $db->insert('tempo.person', ['id' => self::PERSON, 'personnel_number' => '1019', 'first_name' => 'Anna', 'last_name' => 'Weber', 'employment_type' => 'salaried']);
        $db->insert('tempo.person_role', ['person_id' => self::PERSON, 'role' => 'payroll']);
        $account = Account::invite(self::PERSON, Username::fromString('1019'), Language::German, new \DateTimeImmutable());
        $account->completeRegistration($container->get(PasswordHasher::class)->hash('Baustelle-2026'), Language::German, new \DateTimeImmutable());
        $container->get(AccountRepository::class)->add($account);
        $container->get(UnitOfWork::class)->commit();

        $client->request('POST', '/api/office/auth/login', ['json' => ['username' => '1019', 'password' => 'Baustelle-2026'], 'headers' => ['Accept' => 'application/json']]);
        self::assertResponseStatusCodeSame(200);

        $response = $client->request('GET', '/api/office/public-holidays?year=2026', ['headers' => ['Accept' => 'application/json']]);
        self::assertResponseStatusCodeSame(200);
        $list = $response->toArray();
        self::assertCount(13, $list);
        self::assertSame(['date' => '2026-12-25', 'name' => '1. Weihnachtstag'], $list[11]);

        $client->request('GET', '/api/office/public-holidays?year=abc', ['headers' => ['Accept' => 'application/json']]);
        self::assertGreaterThanOrEqual(400, $client->getResponse()?->getStatusCode());
        self::assertLessThan(500, $client->getResponse()?->getStatusCode());
    }
}
