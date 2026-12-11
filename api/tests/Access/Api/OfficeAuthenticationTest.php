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
use App\Access\Domain\Totp;
use App\Access\Domain\Username;
use Doctrine\DBAL\Connection;
use Symfony\Component\BrowserKit\Cookie;

/**
 * Office sign-in (ADR 0005): e-mail and the same password as on the phone, second factor (TOTP), own short session,
 * the phone stays signed in. Needs the migrated test database: bin/console doctrine:migrations:migrate --env=test
 */
final class OfficeAuthenticationTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;
    private const PERSON = '00000000-0000-4000-8000-000000001001';
    private const PASSWORD = 'Baustelle-2026';
    private const EMAIL = 'stefan.maurer@k-baumann.example';

    private Client $client;
    private Connection $db;
    private int $auditStart;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $this->db = $container->get(Connection::class);
        $this->db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.second_factor, tempo.recovery_code, tempo.account, tempo.person_role, tempo.person CASCADE');
        $this->db->insert('tempo.person', ['id' => self::PERSON, 'personnel_number' => '1001', 'first_name' => 'Stefan', 'last_name' => 'Maurer', 'employment_type' => 'wage_earner']);
        $this->db->insert('tempo.person_role', ['person_id' => self::PERSON, 'role' => 'site_foreman']);
        $container->get(AccountRepository::class)->add(Account::invite(self::PERSON, Username::fromString('1001'), Language::German, new \DateTimeImmutable()));
        $container->get(UnitOfWork::class)->commit();
        $this->db->executeStatement('UPDATE tempo.account SET email = :email', ['email' => self::EMAIL]);
        OfficeSignIn::reset();
        $start = $this->db->fetchOne('SELECT coalesce(max(id), 0) FROM audit.entry');
        $this->auditStart = is_numeric($start) ? (int) $start : 0;
    }

    public function testOfficeSignInWithEmailAndSecondFactorKeepsThePhoneSignedIn(): void
    {
        $this->registerPhone();
        $phone = $this->client->getCookieJar()->get('tempo_device', '/api/mobile');
        self::assertNotNull($phone);

        $this->client->getCookieJar()->clear();
        $this->post('/api/office/auth/login', ['login' => 'Stefan.Maurer@K-Baumann.example', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['account' => ['username' => '1001'], 'secondFactor' => 'setup_required', 'endsAt' => null]);
        self::assertStringStartsWith('otpauth://totp/', $this->text('secondFactorSetup', 'otpauthUri'));
        self::assertStringContainsString('<svg', $this->text('secondFactorSetup', 'qrCodeSvg'));
        $secret = str_replace(' ', '', $this->text('secondFactorSetup', 'secret'));
        self::assertNull($this->client->getCookieJar()->get('tempo_office', '/api/office'), 'no session before the second factor');
        self::assertNotNull($this->client->getCookieJar()->get('tempo_office_second_factor', '/api/office/auth'));

        $this->get('/api/office/auth/me');
        self::assertResponseStatusCodeSame(401);

        $this->post('/api/office/auth/second-factor', ['code' => Totp::codeAt($secret, Totp::step(new \DateTimeImmutable()))]);
        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['secondFactor' => null, 'idleTimeoutSeconds' => 1800, 'account' => ['role' => 'site_foreman', 'permissions' => ['office.use' => 'all', 'office.site_foreman' => 'all']]]);
        $codes = $this->field('recoveryCodes');
        self::assertIsArray($codes);
        self::assertCount(10, $codes);
        self::assertNull($this->client->getCookieJar()->get('tempo_device', '/api/mobile'), 'no device for the office');
        self::assertNotNull($this->client->getCookieJar()->get('tempo_office', '/api/office'));
        self::assertNotNull($this->db->fetchOne('SELECT second_factor_at FROM tempo.office_session'));

        $this->get('/api/office/auth/me');
        self::assertResponseIsSuccessful();
        self::assertJsonContains(['account' => ['firstName' => 'Stefan'], 'recoveryCodes' => null]);

        $this->client->getCookieJar()->clear();
        $this->client->getCookieJar()->set($phone);
        $this->get('/api/mobile/auth/me');
        self::assertResponseIsSuccessful();
    }

    public function testSecondSignInAsksForTheCodeAndACodeWorksOnlyOnce(): void
    {
        $this->registerPhone();
        OfficeSignIn::signIn($this->client, $this->db, self::EMAIL, self::PASSWORD);
        $step = $this->db->fetchOne('SELECT last_used_step FROM tempo.second_factor WHERE confirmed_at IS NOT NULL');
        self::assertIsNumeric($step);
        $used = Totp::codeAt(OfficeSignIn::secret(self::EMAIL), (int) $step);

        $this->client->getCookieJar()->clear();
        $this->post('/api/office/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]);
        self::assertJsonContains(['secondFactor' => 'required', 'secondFactorSetup' => null]);

        $this->post('/api/office/auth/second-factor', ['code' => $used]);
        self::assertResponseStatusCodeSame(401);
        self::assertJsonContains(['code' => 'invalid_code', 'remainingAttempts' => 4]);

        $this->post('/api/office/auth/second-factor', ['code' => OfficeSignIn::code($this->db, self::EMAIL)]);
        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['recoveryCodes' => null]);
    }

    public function testRecoveryCodeWorksOnce(): void
    {
        $this->registerPhone();
        $codes = OfficeSignIn::signIn($this->client, $this->db, self::EMAIL, self::PASSWORD)['recoveryCodes'] ?? null;
        self::assertIsArray($codes);
        self::assertIsString($codes[0]);

        foreach ([200, 401] as $expected) {
            $this->client->getCookieJar()->clear();
            $this->post('/api/office/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]);
            $this->post('/api/office/auth/second-factor', ['code' => strtolower($codes[0])]);
            self::assertResponseStatusCodeSame($expected);
        }
        self::assertEquals(9, $this->db->fetchOne('SELECT count(*) FROM tempo.recovery_code WHERE used_at IS NULL AND revoked_at IS NULL'));
    }

    public function testWrongCodesLockLikeWrongPasswords(): void
    {
        $this->registerPhone();
        OfficeSignIn::signIn($this->client, $this->db, self::EMAIL, self::PASSWORD);
        $this->client->getCookieJar()->clear();

        // A correct password does not reset the attempts before the second factor
        $this->post('/api/office/auth/login', ['login' => self::EMAIL, 'password' => 'falsch-123']);
        self::assertJsonContains(['remainingAttempts' => 4]);
        $this->post('/api/office/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]);
        $this->post('/api/office/auth/second-factor', ['code' => '000000']);
        self::assertJsonContains(['code' => 'invalid_code', 'remainingAttempts' => 3]);
        $this->post('/api/office/auth/second-factor', ['code' => '000000']);
        $this->post('/api/office/auth/second-factor', ['code' => '000000']);
        $this->post('/api/office/auth/second-factor', ['code' => '000000']);
        self::assertResponseStatusCodeSame(429);
        self::assertJsonContains(['code' => 'temporarily_locked']);
        self::assertEquals(1, $this->db->fetchOne("SELECT count(*) FROM audit.entry WHERE id > :start AND action = 'SIGN_IN' AND new_values->>'event' = 'second_factor_failed' AND new_values->>'reason' = 'temporarily_locked'", ['start' => $this->auditStart]));
    }

    public function testSecondStepNeedsThePasswordFirst(): void
    {
        $this->post('/api/office/auth/second-factor', ['code' => '123456']);
        self::assertResponseStatusCodeSame(401);
        self::assertJsonContains(['code' => 'second_factor_expired']);
    }

    public function testOfficeSignOutLeavesThePhoneAlone(): void
    {
        $this->registerPhone();
        OfficeSignIn::signIn($this->client, $this->db, self::EMAIL, self::PASSWORD);
        self::assertResponseStatusCodeSame(200);

        $this->post('/api/office/auth/logout', null);
        self::assertResponseStatusCodeSame(204);

        $this->get('/api/office/auth/me');
        self::assertResponseStatusCodeSame(401);
        self::assertJsonContains(['code' => 'unauthenticated']);

        $this->get('/api/mobile/auth/me');
        self::assertResponseIsSuccessful();
    }

    public function testSignInsAreRecordedWithChannel(): void
    {
        $this->registerPhone();
        $this->client->getCookieJar()->clear();
        $this->post('/api/office/auth/login', ['login' => self::EMAIL, 'password' => 'falsch-123']);
        OfficeSignIn::signIn($this->client, $this->db, self::EMAIL, self::PASSWORD);
        $this->post('/api/office/auth/logout', null);
        $this->post('/api/office/auth/login', ['login' => 'niemand@k-baumann.example', 'password' => 'falsch-123']);

        $rows = $this->db->fetchAllAssociative("SELECT channel, person_id, new_values->>'event' AS event, new_values->>'second_factor' AS factor, request_id FROM audit.entry WHERE id > :start AND action = 'SIGN_IN' ORDER BY id", ['start' => $this->auditStart]);
        self::assertSame(
            [['mobile', 'signed_in', null], ['office', 'sign_in_failed', null], ['office', 'second_factor_set_up', 'totp'], ['office', 'signed_in', 'totp'], ['office', 'signed_out', null], ['office', 'sign_in_failed', null]],
            array_map(static fn (array $r): array => [$r['channel'], $r['event'], $r['factor']], $rows),
        );
        self::assertNull($rows[5]['person_id'], 'unknown login without person');
        self::assertNotNull($rows[1]['request_id']);
        $secrets = $this->db->fetchOne("SELECT count(*) FROM audit.entry WHERE id > :start AND table_name = 'second_factor' AND new_values->>'totp_secret' NOT LIKE '***%'", ['start' => $this->auditStart]);
        self::assertEquals(0, $secrets, 'the encrypted secret is masked in the audit log');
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
        OfficeSignIn::signIn($this->client, $this->db, self::EMAIL, self::PASSWORD);
        self::assertInstanceOf(Cookie::class, $this->client->getCookieJar()->get('tempo_office', '/api/office'));

        $this->db->executeStatement("UPDATE tempo.office_session SET last_activity_at = now() - interval '31 minutes'");

        $this->get('/api/office/auth/me');
        self::assertResponseStatusCodeSame(401);
        self::assertJsonContains(['code' => 'office_session_expired']);
        self::assertSame('idle', $this->db->fetchOne('SELECT end_reason FROM tempo.office_session'));
        self::assertEquals(1, $this->db->fetchOne("SELECT count(*) FROM audit.entry WHERE id > :start AND action = 'SIGN_IN' AND new_values->>'event' = 'session_ended' AND new_values->>'reason' = 'idle'", ['start' => $this->auditStart]));
    }

    public function testFirstSignInWithTheLetterAtTheOffice(): void
    {
        $letter = static::getContainer()->get(IssueLetterHandler::class)->handle('1001');

        $this->post('/api/office/auth/login', ['login' => '1001', 'password' => $letter->oneTimePassword]);
        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['account' => ['username' => '1001'], 'passwordChangeRequired' => true, 'endsAt' => null]);
        self::assertNull($this->client->getCookieJar()->get('tempo_office', '/api/office'), 'no session before the own password');
        self::assertNotNull($this->client->getCookieJar()->get('tempo_office_registration', '/api/office/auth'));

        $this->post('/api/office/auth/password', ['newPassword' => $letter->oneTimePassword]);
        self::assertResponseStatusCodeSame(422);
        self::assertJsonContains(['code' => 'password_policy_violated']);

        $this->post('/api/office/auth/password', ['newPassword' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(200);
        self::assertJsonContains(['passwordChangeRequired' => false, 'secondFactor' => 'setup_required', 'account' => ['firstName' => 'Stefan']]);
        self::assertNull($this->client->getCookieJar()->get('tempo_office', '/api/office'), 'no session before the second factor');

        $secret = str_replace(' ', '', $this->text('secondFactorSetup', 'secret'));
        $this->post('/api/office/auth/second-factor', ['code' => Totp::codeAt($secret, Totp::step(new \DateTimeImmutable()))]);
        self::assertResponseStatusCodeSame(200);
        self::assertNotNull($this->client->getCookieJar()->get('tempo_office', '/api/office'));
        self::assertNull($this->client->getCookieJar()->get('tempo_device', '/api/mobile'), 'no device for the office');
        self::assertSame('active', $this->db->fetchOne('SELECT status FROM tempo.account'));
        self::assertEquals(0, $this->db->fetchOne('SELECT count(*) FROM tempo.device'));

        // The letter is used up; the phone is linked with the new password
        $this->client->getCookieJar()->clear();
        $this->post('/api/mobile/auth/login', ['username' => '1001', 'password' => $letter->oneTimePassword]);
        self::assertResponseStatusCodeSame(401);
        $this->post('/api/mobile/auth/login', ['username' => '1001', 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(200);
        self::assertNotNull($this->client->getCookieJar()->get('tempo_device', '/api/mobile'));
    }

    public function testFieldWorkerRegistersOnThePhone(): void
    {
        $this->db->executeStatement("UPDATE tempo.person_role SET role = 'skilled_worker'");
        $letter = static::getContainer()->get(IssueLetterHandler::class)->handle('1001');

        $this->post('/api/office/auth/login', ['login' => '1001', 'password' => $letter->oneTimePassword]);
        self::assertResponseStatusCodeSame(403);
        self::assertJsonContains(['code' => 'register_on_phone']);
    }

    public function testFieldWorkerIsNotLetIntoTheOffice(): void
    {
        $this->registerPhone();
        $this->db->executeStatement("UPDATE tempo.person_role SET role = 'skilled_worker'");

        $this->post('/api/office/auth/login', ['login' => self::EMAIL, 'password' => self::PASSWORD]);
        self::assertResponseStatusCodeSame(403);
        self::assertJsonContains(['code' => 'office_not_permitted']);
        self::assertNull($this->client->getCookieJar()->get('tempo_office_second_factor', '/api/office/auth'));
        self::assertEquals(0, $this->db->fetchOne('SELECT count(*) FROM tempo.second_factor'));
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

        $this->post('/api/office/auth/login', ['login' => '1001', 'password' => 'falsch-123']);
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

    /** Value at a path in the last JSON answer */
    private function field(string ...$path): mixed
    {
        $value = json_decode((string) $this->client->getResponse()?->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        foreach ($path as $key) {
            $value = \is_array($value) ? ($value[$key] ?? null) : null;
        }

        return $value;
    }

    private function text(string ...$path): string
    {
        $value = $this->field(...$path);
        self::assertIsString($value);

        return $value;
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
