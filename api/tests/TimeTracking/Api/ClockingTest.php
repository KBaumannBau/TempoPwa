<?php

declare(strict_types=1);

namespace App\Tests\TimeTracking\Api;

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
use Symfony\Component\Uid\Uuid;

/** Clocking on the phone and the crew of today in the office overview (tempo-pl6.1, tempo-pl6.2). */
final class ClockingTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;
    private const WORKER = '00000000-0000-4000-8000-000000001001';
    private const SITE_FOREMAN = '00000000-0000-4000-8000-000000001002';
    private const OTHER_FOREMAN = '00000000-0000-4000-8000-000000001004';
    private const SITE_MANAGER = '00000000-0000-4000-8000-000000001017';
    private const PASSWORD = 'Baustelle-2026';
    private const JSON = ['Accept' => 'application/json'];

    private Client $client;
    private Connection $db;
    private string $site = '';
    private string $otherSite = '';

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();
        $this->db = $container->get(Connection::class);
        $this->db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.second_factor, tempo.recovery_code, tempo.account, tempo.person_role, tempo.person_site_role, tempo.clock_event, tempo.work_day, tempo.site, tempo.person CASCADE');
        OfficeSignIn::reset();
        $people = [
            [self::WORKER, '1001', 'Stefan', 'Brandl', 'skilled_worker', 'wage_earner'], [self::SITE_FOREMAN, '1002', 'Martin', 'Keller', 'site_foreman', 'salaried'],
            [self::OTHER_FOREMAN, '1004', 'Josef', 'Huber', 'site_foreman', 'salaried'], [self::SITE_MANAGER, '1017', 'Willibald', 'Bürger', 'site_manager', 'salaried'],
        ];
        foreach ($people as [$id, $number, $first, $last, $role, $type]) {
            $this->db->insert('tempo.person', ['id' => $id, 'personnel_number' => $number, 'first_name' => $first, 'last_name' => $last, 'employment_type' => $type]);
            $this->db->insert('tempo.person_role', ['person_id' => $id, 'role' => $role, 'valid_from' => '2020-01-01']);
            $account = Account::invite($id, Username::fromString($number), Language::German, new \DateTimeImmutable());
            $account->completeRegistration($container->get(PasswordHasher::class)->hash(self::PASSWORD), Language::German, new \DateTimeImmutable());
            $container->get(AccountRepository::class)->add($account);
        }
        $container->get(UnitOfWork::class)->commit();
        $this->site = $this->site('25050', self::SITE_FOREMAN);
        $this->otherSite = $this->site('25062', self::OTHER_FOREMAN);
    }

    public function testClockStartPauseEndIdempotent(): void
    {
        $this->signInPhone('1001');
        $today = $this->client->request('GET', '/api/mobile/today', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame('off', $today['state']);
        self::assertSame('Stefan', $today['firstName']);
        self::assertSame(['25062', '25050'], array_column($today['sites'], 'costCenter'));

        $start = $this->clock('start', '-2 hours', $this->site);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('sent_later', $start['origin']);
        // the same event again (outbox): stored once
        $again = $this->post(['eventId' => $start['id'], 'kind' => 'start', 'clientTime' => $this->time('-2 hours'), 'siteId' => $this->site]);
        self::assertSame($start['id'], $again['id']);
        self::assertSame(1, $this->number('SELECT count(*) FROM tempo.clock_event'));
        // same id, other content
        $this->post(['eventId' => $start['id'], 'kind' => 'end', 'clientTime' => $this->time('-2 hours')]);
        self::assertResponseStatusCodeSame(409);
        self::assertSame('clock_event_conflict', $this->code());

        $this->clock('pause', '-60 minutes');
        $this->clock('resume', '-30 minutes');
        $today = $this->client->request('GET', '/api/mobile/today', ['headers' => self::JSON])->toArray();
        self::assertSame('working', $today['state']);
        self::assertSame(90, $today['workMinutes']);
        self::assertSame(30, $today['pauseMinutes']);
        self::assertSame($this->site, $today['siteId']);
        self::assertSame(['start', 'pause', 'resume'], array_column($today['events'], 'kind'));

        $this->clock('end', 'now');
        $today = $this->client->request('GET', '/api/mobile/today', ['headers' => self::JSON])->toArray();
        self::assertSame('finished', $today['state']);
    }

    public function testRejections(): void
    {
        $this->signInPhone('1001');
        $this->clock('start', 'now');
        self::assertResponseStatusCodeSame(422);
        self::assertSame('site_required', $this->code());
        $this->clock('start', '+1 hour', $this->site);
        self::assertSame('clock_event_in_future', $this->code());
        $this->db->executeStatement('UPDATE tempo.site SET archived_at = now() WHERE id = :id', ['id' => $this->otherSite]);
        $this->clock('start', 'now', $this->otherSite);
        self::assertSame('site_invalid', $this->code());
    }

    public function testUndoSmokingBreak(): void
    {
        $this->signInPhone('1001');
        $this->clock('start', '-1 hour', $this->site);
        $break = $this->post(['eventId' => Uuid::v7()->toRfc4122(), 'kind' => 'pause', 'clientTime' => $this->time('now'), 'smoking' => true]);
        self::assertTrue($break['smoking']);
        $today = $this->client->request('GET', '/api/mobile/today', ['headers' => self::JSON])->toArray();
        self::assertSame('pause', $today['state']);
        self::assertNotNull($today['smokingEndsAt']);

        $undoId = Uuid::v7()->toRfc4122();
        $breakId = $break['id'];
        self::assertIsString($breakId);
        $undo = $this->client->request('POST', "/api/mobile/clock-events/$breakId/undo", ['headers' => self::JSON, 'json' => ['eventId' => $undoId]])->toArray();
        self::assertResponseStatusCodeSame(201);
        self::assertSame($breakId, $undo['replacesId']);
        $this->client->request('POST', "/api/mobile/clock-events/$breakId/undo", ['headers' => self::JSON, 'json' => ['eventId' => $undoId]]);
        self::assertResponseStatusCodeSame(201);
        $today = $this->client->request('GET', '/api/mobile/today', ['headers' => self::JSON])->toArray();
        self::assertSame('working', $today['state']);
        self::assertSame(0, $today['pauseMinutes']);
        self::assertSame(2, $this->number('SELECT count(*) FROM tempo.clock_event WHERE smoking'));
    }

    public function testSiteForemanSeesWhoClockedOnHisSites(): void
    {
        $this->signInPhone('1001');
        $this->clock('start', '-90 minutes', $this->site);

        OfficeSignIn::signIn($this->client, $this->db, '1002', self::PASSWORD);
        $overview = $this->client->request('GET', '/api/office/site-foreman/overview', ['headers' => self::JSON])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertCount(1, $overview['crew']);
        self::assertSame('Brandl', $overview['crew'][0]['lastName']);
        self::assertSame('working', $overview['crew'][0]['state']);
        self::assertSame($this->site, $overview['crew'][0]['siteId']);
        self::assertSame(90, $overview['crew'][0]['workMinutes']);
    }

    public function testOtherSiteForemanSeesNothing(): void
    {
        $this->signInPhone('1001');
        $this->clock('start', '-90 minutes', $this->site);

        OfficeSignIn::signIn($this->client, $this->db, '1004', self::PASSWORD);
        $overview = $this->client->request('GET', '/api/office/site-foreman/overview', ['headers' => self::JSON])->toArray();
        self::assertSame([], $overview['crew']);
    }

    private function code(): mixed
    {
        return $this->client->getResponse()?->toArray(false)['code'] ?? null;
    }

    private function signInPhone(string $username): void
    {
        $this->client->request('POST', '/api/mobile/auth/login', ['headers' => self::JSON, 'json' => ['username' => $username, 'password' => self::PASSWORD]]);
        self::assertResponseIsSuccessful();
    }

    /** @return array<string, mixed> */
    private function clock(string $kind, string $when, ?string $site = null): array
    {
        return $this->post(['eventId' => Uuid::v7()->toRfc4122(), 'kind' => $kind, 'clientTime' => $this->time($when), 'siteId' => $site]);
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return array<string, mixed>
     */
    private function post(array $body): array
    {
        return $this->client->request('POST', '/api/mobile/clock-events', ['headers' => self::JSON, 'json' => $body])->toArray(false);
    }

    private function time(string $when): string
    {
        return (new \DateTimeImmutable($when, new \DateTimeZone('Europe/Berlin')))->format(\DATE_ATOM);
    }

    private function site(string $costCenter, string $foreman): string
    {
        $id = $this->db->fetchOne("INSERT INTO tempo.site (cost_center, street, postal_code_city) VALUES (:cc, 'Hauptstraße 1', '84028 Landshut') RETURNING id", ['cc' => $costCenter]);
        self::assertIsString($id);
        $this->db->insert('tempo.person_site_role', ['person_id' => self::SITE_MANAGER, 'site_id' => $id, 'role' => 'site_manager', 'valid_from' => '2026-01-01']);
        $this->db->insert('tempo.person_site_role', ['person_id' => $foreman, 'site_id' => $id, 'role' => 'site_foreman', 'valid_from' => '2026-01-01']);

        return $id;
    }

    /** @param array<string, string> $params */
    private function number(string $sql, array $params = []): int
    {
        $n = $this->db->fetchOne($sql, $params);

        return \is_numeric($n) ? (int) $n : -1;
    }
}
