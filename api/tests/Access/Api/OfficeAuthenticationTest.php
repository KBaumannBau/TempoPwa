<?php

declare(strict_types=1);

namespace App\Tests\Access\Api;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Access\Application\IssueLetterHandler;
use App\Access\Application\UnitOfWork;
use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\Language;
use App\Access\Domain\Username;
use Doctrine\DBAL\Connection;
use Symfony\Component\BrowserKit\Cookie;

/**
 * Office sign-in (ADR 0005): same password as on the phone, own short session, the phone stays signed in.
 * Needs the migrated test database: bin/console doctrine:migrations:migrate --env=test
 */
final class OfficeAuthenticationTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;
    private const PERSON = '00000000-0000-4000-8000-000000001001';
    private const PASSWORD = 'Baustelle-2026';

    private Client $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        /** @var Connection $db */
        $db = $container->get(Connection::class);
        $db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.account, tempo.person_role, tempo.person CASCADE');
        $db->insert('tempo.person', ['id' => self::PERSON, 'personnel_number' => '1001', 'first_name' => 'Stefan', 'last_name' => 'Maurer', 'employment_type' => 'wage_earner']);
        $db->insert('tempo.person_role', ['person_id' => self::PERSON, 'role' => 'site_foreman']);
        $container->get(AccountRepository::class)->add(Account::invite(self::PERSON, Username::fromString('1001'), Language::German, new \DateTimeImmutable()));
        $container->get(UnitOfWork::class)->commit();
    }

    public function testOfficeSignInKeepsThePhoneSignedIn(): void
    {
        $this->registerPhone();
        $phone = $this->client->getCookieJar()->get('tempo_device', '/api/mobile');
        self::assertNotNull($phone);

        $this->client->getCookieJar()->clear();
        $this->post('/api/office/auth/login', ['username' => '1001', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['account' => ['username' => '1001', 'role' => 'site_foreman', 'permissions' => ['office.use' => 'all', 'office.site_foreman' => 'all', 'app.worker' => 'all']], 'idleTimeoutSeconds' => 1800]);
        self::assertNull($this->client->getCookieJar()->get('tempo_device', '/api/mobile'), 'no device for the office');
        self::assertNotNull($this->client->getCookieJar()->get('tempo_office', '/api/office'));

        $this->get('/api/office/auth/me');
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['account' => ['firstName' => 'Stefan']]);

        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set($phone);
        $this->get('/api/mobile/auth/me');
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['username' => '1001']);
    }

    public function testOfficeSignOutLeavesThePhoneAlone(): void
    {
        $this->registerPhone();
        $this->post('/api/office/auth/login', ['username' => '1001', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(200);

        $this->post('/api/office/auth/logout', null);
        self::assertResponseStatusCodeSame(204);

        $this->get('/api/office/auth/me');
        self::assertResponseStatusCodeSame(401);
        self::assertJsonContains(['code' => 'unauthenticated']);

        $this->get('/api/mobile/auth/me');
        self::assertResponseIsSuccessful();
    }

    public function testPhoneCookieDoesNotOpenTheOffice(): void
    {
        $this->registerPhone();

        $this->get('/api/office/auth/me');
        self::assertResponseStatusCodeSame(401);
        self::assertJsonContains(['code' => 'unauthenticated']);
    }

    public function testSessionEndsAfterThirtyMinutesWithoutRequest(): void
    {
        $this->registerPhone();
        $this->client->getCookieJar()->clear();
        $this->post('/api/office/auth/login', ['username' => '1001', 'password' => self::PASSWORD]);
        $office = $this->client->getCookieJar()->get('tempo_office', '/api/office');
        self::assertInstanceOf(Cookie::class, $office);

        static::getContainer()->get(Connection::class)->executeStatement("UPDATE tempo.office_session SET last_activity_at = now() - interval '31 minutes'");

        $this->get('/api/office/auth/me');
        self::assertResponseStatusCodeSame(401);
        self::assertJsonContains(['code' => 'office_session_expired']);
        self::assertSame('idle', static::getContainer()->get(Connection::class)->fetchOne('SELECT end_reason FROM tempo.office_session'));
    }

    public function testFirstSignInWithTheLetterAtTheOffice(): void
    {
        $letter = static::getContainer()->get(IssueLetterHandler::class)->handle('1001');

        $this->post('/api/office/auth/login', ['username' => '1001', 'password' => $letter->oneTimePassword]);
        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['account' => ['username' => '1001'], 'passwordChangeRequired' => true, 'endsAt' => null]);
        self::assertNull($this->client->getCookieJar()->get('tempo_office', '/api/office'), 'no session before the own password');
        self::assertNotNull($this->client->getCookieJar()->get('tempo_office_registration', '/api/office/auth'));

        $this->get('/api/office/auth/me');
        self::assertResponseStatusCodeSame(401);

        $this->post('/api/office/auth/password', ['newPassword' => $letter->oneTimePassword]);
        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['code' => 'password_policy_violated']);

        $this->post('/api/office/auth/password', ['newPassword' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['passwordChangeRequired' => false, 'idleTimeoutSeconds' => 1800, 'account' => ['firstName' => 'Stefan']]);
        self::assertNotNull($this->client->getCookieJar()->get('tempo_office', '/api/office'));
        self::assertNull($this->client->getCookieJar()->get('tempo_device', '/api/mobile'), 'no device for the office');

        $this->get('/api/office/auth/me');
        self::assertResponseIsSuccessful();
        $db = static::getContainer()->get(Connection::class);
        self::assertSame('active', $db->fetchOne('SELECT status FROM tempo.account'));
        self::assertEquals(0, $db->fetchOne('SELECT count(*) FROM tempo.device'));

        // The letter is used up; the phone is linked with the new password
        $this->client->getCookieJar()->clear();
        $this->post('/api/mobile/auth/login', ['username' => '1001', 'password' => $letter->oneTimePassword]);
        self::assertResponseStatusCodeSame(401);
        $this->post('/api/mobile/auth/login', ['username' => '1001', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['passwordChangeRequired' => false]);
        self::assertNotNull($this->client->getCookieJar()->get('tempo_device', '/api/mobile'));
    }

    public function testFieldWorkerRegistersOnThePhone(): void
    {
        static::getContainer()->get(Connection::class)->executeStatement("UPDATE tempo.person_role SET role = 'skilled_worker'");
        $letter = static::getContainer()->get(IssueLetterHandler::class)->handle('1001');

        $this->post('/api/office/auth/login', ['username' => '1001', 'password' => $letter->oneTimePassword]);
        self::assertResponseStatusCodeSame(403);
        self::assertJsonContains(['code' => 'register_on_phone']);
    }

    public function testPhoneRegistrationDoesNotOpenTheOffice(): void
    {
        $letter = static::getContainer()->get(IssueLetterHandler::class)->handle('1001');
        $this->post('/api/mobile/auth/login', ['username' => '1001', 'password' => $letter->oneTimePassword]);
        self::assertJsonContains(['passwordChangeRequired' => true]);

        $this->post('/api/office/auth/password', ['newPassword' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(401);
        self::assertJsonContains(['code' => 'registration_expired']);
    }

    public function testWrongPasswordCountsLikeOnThePhone(): void
    {
        $this->registerPhone();

        $this->post('/api/office/auth/login', ['username' => '1001', 'password' => 'falsch-123']);
        self::assertResponseStatusCodeSame(401);
        self::assertJsonContains(['code' => 'invalid_credentials', 'remainingAttempts' => 4]);

        $this->post('/api/mobile/auth/login', ['username' => '1001', 'password' => 'falsch-123']);
        self::assertJsonContains(['code' => 'invalid_credentials', 'remainingAttempts' => 3]);
    }

    private function registerPhone(): void
    {
        $letter = static::getContainer()->get(IssueLetterHandler::class)->handle('1001');
        $this->post('/api/mobile/auth/login', ['username' => '1001', 'password' => $letter->oneTimePassword]);
        $this->post('/api/mobile/auth/password', ['newPassword' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(204);
    }

    private function get(string $url): void
    {
        $this->client->request('GET', $url, ['headers' => ['Accept' => 'application/json']]);
    }

    /** @param array<string, string>|null $json */
    private function post(string $url, ?array $json): void
    {
        $this->client->request('POST', $url, ['json' => $json ?? new \stdClass(), 'headers' => ['Accept' => 'application/json']]);
    }
}
