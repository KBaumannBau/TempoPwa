<?php

declare(strict_types=1);

namespace App\Tests\System\Database;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Access\Application\IssueLetterHandler;
use App\Access\Application\UnitOfWork;
use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\Language;
use App\Access\Domain\Username;
use App\Tests\DatabaseValues;
use Doctrine\DBAL\Connection;

/** The request listener sets the context centrally: changes in a request carry person and channel. */
final class RequestContextApiTest extends ApiTestCase
{
    use DatabaseValues;

    protected static ?bool $alwaysBootKernel = true;
    private const PERSON = '00000000-0000-4000-8000-000000001001';

    private Client $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $db = $container->get(Connection::class);
        $db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.account, tempo.person_role, tempo.person CASCADE');
        $db->insert('tempo.person', ['id' => self::PERSON, 'personnel_number' => '1001', 'first_name' => 'Stefan', 'last_name' => 'Maurer', 'employment_type' => 'wage_earner']);
        $db->insert('tempo.person_role', ['person_id' => self::PERSON, 'role' => 'skilled_worker']);
        $container->get(AccountRepository::class)->add(Account::invite(self::PERSON, Username::fromString('1001'), Language::German, new \DateTimeImmutable()));
        $container->get(UnitOfWork::class)->commit();
    }

    public function testSignOutOfThePhoneIsAuditedWithPersonAndChannel(): void
    {
        $letter = static::getContainer()->get(IssueLetterHandler::class)->handle('1001');
        $this->post('/api/mobile/auth/login', ['username' => '1001', 'password' => $letter->oneTimePassword]);
        $this->post('/api/mobile/auth/password', ['newPassword' => 'Baustelle-2026']);
        self::assertResponseStatusCodeSame(204);

        $this->post('/api/mobile/auth/logout', null);
        self::assertResponseStatusCodeSame(204);

        $db = static::getContainer()->get(Connection::class);
        $entry = $db->fetchAssociative("SELECT * FROM audit.entry WHERE table_name = 'device' AND action = 'UPDATE' ORDER BY id DESC LIMIT 1");
        self::assertIsArray($entry);
        self::assertSame('signed_out', self::jsonColumn($entry['new_values'])['status']);
        self::assertSame(self::PERSON, $entry['person_id']);
        self::assertSame('skilled_worker', $entry['role']);
        self::assertSame('mobile', $entry['channel']);

        // After the request the connection is back with the login user, without a person
        self::assertNotSame('tempo_app', $db->fetchOne('SELECT current_user'));
        self::assertNull($db->fetchOne('SELECT tempo.current_person_id()'));
    }

    /** @param array<string, mixed>|null $json */
    private function post(string $url, ?array $json): void
    {
        $this->client->request('POST', $url, ['json' => $json ?? new \stdClass(), 'headers' => ['Accept' => 'application/json']]);
    }
}
