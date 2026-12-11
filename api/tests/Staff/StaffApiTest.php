<?php

declare(strict_types=1);

namespace App\Tests\Staff;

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

/** Staff master data in the office (tempo-6di.5). */
final class StaffApiTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;
    private const PAYROLL = '00000000-0000-4000-8000-000000001019';
    private const ADMIN = '00000000-0000-4000-8000-000000001023';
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
        $this->db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.second_factor, tempo.recovery_code, tempo.account, tempo.person_role, tempo.person_working_time, tempo.person_vacation_entitlement, tempo.person_child, tempo.person_site_role, tempo.stand_in, tempo.person CASCADE');
        OfficeSignIn::reset();
        foreach ([[self::PAYROLL, '1019', 'Anna', 'Weber', 'payroll', 'salaried'], [self::ADMIN, '1023', 'Petra', 'Lang', 'admin', 'salaried'], [self::WORKER, '1001', 'Jonas', 'Becker', 'skilled_worker', 'wage_earner']] as [$id, $number, $first, $last, $role, $type]) {
            $this->db->insert('tempo.person', ['id' => $id, 'personnel_number' => $number, 'first_name' => $first, 'last_name' => $last, 'employment_type' => $type, 'entry_date' => '2020-04-01']);
            $this->db->insert('tempo.person_role', ['person_id' => $id, 'role' => $role, 'valid_from' => '2020-01-01']);
            $account = Account::invite($id, Username::fromString($number), Language::German, new \DateTimeImmutable());
            $account->completeRegistration($container->get(PasswordHasher::class)->hash(self::PASSWORD), Language::German, new \DateTimeImmutable());
            $container->get(AccountRepository::class)->add($account);
        }
        $this->db->insert('tempo.person_working_time', ['person_id' => self::WORKER, 'valid_from' => '2020-04-01', 'target_mon_thu' => 8.5, 'target_fri' => 7, 'employment_type' => 'wage_earner']);
        $this->db->insert('tempo.person_vacation_entitlement', ['person_id' => self::WORKER, 'valid_from' => '2020-04-01', 'days_per_year' => 30]);
        $container->get(UnitOfWork::class)->commit();
    }

    public function testOnlyStaffManagement(): void
    {
        OfficeSignIn::signIn($this->client, $this->db, '1023', self::PASSWORD);
        $this->client->request('GET', '/api/office/staff', ['headers' => self::JSON]);
        self::assertResponseStatusCodeSame(403);
    }

    public function testCreateChangeAndLetter(): void
    {
        OfficeSignIn::signIn($this->client, $this->db, '1019', self::PASSWORD);
        $list = $this->client->request('GET', '/api/office/staff', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        // Admin is not staff of the payroll office
        self::assertSame(['Becker', 'Weber'], array_column($list, 'lastName'));
        self::assertSame(8.5, $list[0]['workingTime']['targetMonThu']);
        self::assertSame(30, (int) $list[0]['vacationDaysPerYear']);

        $created = $this->client->request('POST', '/api/office/staff', ['headers' => self::JSON, 'json' => [
            'firstName' => 'Lukas', 'lastName' => 'Brandt', 'employmentType' => 'apprentice', 'role' => 'helper', 'entryDate' => '2027-01-04',
        ]])->toArray();
        self::assertResponseStatusCodeSame(201);
        self::assertSame('1024', $created['personnelNumber']);
        self::assertSame('none', $created['accessStatus']);
        self::assertSame('2027-01-04', $created['plannedWorkingTimes'][0]['validFrom']);
        $id = $created['id'];
        self::assertIsString($id);

        $changed = $this->client->request('POST', "/api/office/staff/$id", ['headers' => self::JSON, 'json' => [
            'contactPhone' => '0170 1234567', 'email' => 'Lukas.Brandt@k-baumann.example', 'under18' => true, 'singleParent' => false,
            'usesApp' => true, 'vacationDaysPerYear' => 32, 'children' => ['03/2019', '11/2022'],
        ]])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertTrue($changed['under18']);
        self::assertSame('lukas.brandt@k-baumann.example', $changed['email']);
        self::assertSame(['03/2019', '11/2022'], $changed['children']);
        self::assertSame(32, (int) $changed['vacationDaysPerYear']);
        // Not entered yet: the vacation of the entry row changes, no row from today that the entry row would end
        self::assertSame(1, $this->number('SELECT count(*) FROM tempo.person_vacation_entitlement WHERE person_id = :id', ['id' => $id]));

        // A removed child stays in the table with removed_at
        $changed = $this->client->request('POST', "/api/office/staff/$id", ['headers' => self::JSON, 'json' => ['vacationDaysPerYear' => 32, 'children' => ['11/2022']]])->toArray();
        self::assertSame(['11/2022'], $changed['children']);
        self::assertSame(2, $this->number('SELECT count(*) FROM tempo.person_child WHERE person_id = :id', ['id' => $id]));

        $this->client->request('POST', "/api/office/staff/$id", ['headers' => self::JSON, 'json' => ['vacationDaysPerYear' => 41]]);
        self::assertResponseStatusCodeSame(422);

        $letter = $this->client->request('POST', "/api/office/staff/$id/letter", ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame('1024', $letter['username']);
        $member = $this->client->request('GET', "/api/office/staff/$id", ['headers' => self::JSON])->toArray();
        self::assertSame('invited', $member['accessStatus']);
        self::assertNotNull($member['letterValidUntil']);
    }

    public function testWorkingTimeFromTheNextMonth(): void
    {
        OfficeSignIn::signIn($this->client, $this->db, '1019', self::PASSWORD);
        $member = $this->client->request('GET', '/api/office/staff/'.self::WORKER, ['headers' => self::JSON])->toArray();
        $earliest = $member['earliestWorkingTimeChange'];
        self::assertIsString($earliest);

        $this->client->request('POST', '/api/office/staff/'.self::WORKER.'/working-time', ['headers' => self::JSON, 'json' => ['validFrom' => (new \DateTimeImmutable($earliest))->modify('-1 day')->format('Y-m-d'), 'employmentType' => 'wage_earner', 'weeklyHours' => 30]]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame('working_time_too_early', $this->client->getResponse()?->toArray(false)['code']);

        $changed = $this->client->request('POST', '/api/office/staff/'.self::WORKER.'/working-time', ['headers' => self::JSON, 'json' => ['validFrom' => $earliest, 'employmentType' => 'salaried']])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame('wage_earner', $changed['employmentType']);
        self::assertSame([['validFrom' => $earliest, 'employmentType' => 'salaried', 'targetMonThu' => 7.5, 'targetFri' => 8.0, 'weeklyHours' => 38.0]], $changed['plannedWorkingTimes']);
    }

    public function testSickNoteDayOneOnlyForManagementLevels(): void
    {
        OfficeSignIn::signIn($this->client, $this->db, '1019', self::PASSWORD);
        $this->client->request('POST', '/api/office/staff/'.self::WORKER.'/sick-note-day-one', ['headers' => self::JSON, 'json' => ['required' => true]]);
        self::assertResponseStatusCodeSame(403);

        $this->client->getKernelBrowser()->getCookieJar()->clear();
        OfficeSignIn::signIn($this->client, $this->db, '1023', self::PASSWORD);
        $changed = $this->client->request('POST', '/api/office/staff/'.self::WORKER.'/sick-note-day-one', ['headers' => self::JSON, 'json' => ['required' => true]])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertTrue($changed['sickNoteDayOne']);
    }

    /** @param array<string, string> $params */
    private function number(string $sql, array $params = []): int
    {
        $value = $this->db->fetchOne($sql, $params);
        self::assertIsNumeric($value);

        return (int) $value;
    }
}
