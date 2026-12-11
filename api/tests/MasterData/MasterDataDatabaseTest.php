<?php

declare(strict_types=1);

namespace App\Tests\MasterData;

use App\Authorization\Application\AccessDecider;
use App\Authorization\Application\ActorFactory;
use App\Authorization\Domain\Permission;
use App\Authorization\Domain\Target;
use App\MasterData\Domain\Site;
use App\MasterData\Domain\SiteAssignment;
use App\MasterData\Domain\SiteRole;
use App\MasterData\Infrastructure\Doctrine\DbalSettings;
use App\MasterData\Infrastructure\Doctrine\DoctrineSiteAssignmentRepository;
use App\MasterData\Infrastructure\Doctrine\DoctrineSiteRepository;
use App\System\Infrastructure\Database\Channel;
use App\System\Infrastructure\Database\DatabaseSession;
use App\Tests\DatabaseValues;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\DriverException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Master data in the database: repositories, own sites, foreman as site foreman, stand-ins, RLS by rights.
 * Needs the migrated test database.
 */
final class MasterDataDatabaseTest extends KernelTestCase
{
    use DatabaseValues;

    private const SITE_MANAGER = '00000000-0000-4000-8000-000000001017';
    private const FOREMAN = '00000000-0000-4000-8000-000000001003';
    private const WORKER = '00000000-0000-4000-8000-000000001001';
    private const PAYROLL = '00000000-0000-4000-8000-000000001019';
    private const ACCOUNTING = '00000000-0000-4000-8000-000000001024';
    private const MANAGEMENT = '00000000-0000-4000-8000-000000001022';
    private const SITE_A = '00000000-0000-4000-8000-00000000a001';
    private const SITE_B = '00000000-0000-4000-8000-00000000b001';

    private Connection $db;
    private DatabaseSession $session;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->db = self::getContainer()->get(Connection::class);
        $this->session = self::getContainer()->get(DatabaseSession::class);
        $this->db->executeStatement('TRUNCATE tempo.office_session, tempo.device, tempo.invitation, tempo.account, tempo.person_role, tempo.person, tempo.site CASCADE');
        foreach ([self::SITE_MANAGER => 'site_manager', self::FOREMAN => 'foreman', self::WORKER => 'skilled_worker', self::PAYROLL => 'payroll', self::ACCOUNTING => 'accounting', self::MANAGEMENT => 'management'] as $id => $role) {
            $this->db->insert('tempo.person', ['id' => $id, 'first_name' => 'Test', 'last_name' => $role]);
            $this->db->insert('tempo.person_role', ['person_id' => $id, 'role' => $role, 'valid_from' => '2020-01-01']);
        }

        $now = new \DateTimeImmutable();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $sites = new DoctrineSiteRepository($this->em);
        $sites->add(Site::create(self::SITE_A, '25050', 'Achleitnerstraße 8', '81545 München', null, true, '2520', null, $now));
        $sites->add(Site::create(self::SITE_B, '25075', 'Alpenveilchenstraße 56a', '81549 München', null, true, null, null, $now));
        $assignments = new DoctrineSiteAssignmentRepository($this->em);
        $assignments->add(SiteAssignment::grant('00000000-0000-4000-8000-0000000000c1', self::SITE_MANAGER, self::SITE_A, SiteRole::SiteManager, new \DateTimeImmutable('2020-01-01'), null, $now));
        $assignments->add(SiteAssignment::grant('00000000-0000-4000-8000-0000000000c2', self::FOREMAN, self::SITE_A, SiteRole::SiteForeman, new \DateTimeImmutable('2020-01-01'), null, $now));
        $this->em->flush();
        $this->em->clear();
    }

    protected function tearDown(): void
    {
        $this->session->clear();
        parent::tearDown();
    }

    public function testRepositories(): void
    {
        $sites = new DoctrineSiteRepository($this->em);
        self::assertSame(['25050', '25075'], array_map(static fn (Site $s): string => $s->costCenter(), $sites->all()));
        self::assertSame(self::SITE_A, $sites->findByCostCenter('25050')?->id());

        $assignments = new DoctrineSiteAssignmentRepository($this->em);
        self::assertCount(2, $assignments->onSite(self::SITE_A, new \DateTimeImmutable()));
        self::assertSame([], $assignments->ofPerson(self::WORKER, new \DateTimeImmutable()));
        self::assertSame(SiteRole::SiteForeman, $assignments->ofPerson(self::FOREMAN, new \DateTimeImmutable())[0]->role());
    }

    public function testOwnSitesAndForemanAsSiteForeman(): void
    {
        $actors = self::getContainer()->get(ActorFactory::class);
        $decider = self::getContainer()->get(AccessDecider::class);
        $siteManager = $actors->forPerson(self::SITE_MANAGER);

        self::assertTrue($decider->can($siteManager, Permission::CostsView, Target::site(self::SITE_A)));
        self::assertFalse($decider->can($siteManager, Permission::CostsView, Target::site(self::SITE_B)));
        self::assertTrue($decider->canAct($siteManager, 'assign', [self::SITE_A]));
        self::assertFalse($decider->canAct($siteManager, 'assign', [self::SITE_B]));

        $foreman = $actors->forPerson(self::FOREMAN);
        self::assertTrue($foreman->actsAsSiteForeman());
        self::assertTrue($decider->can($foreman, Permission::AppSiteForeman));

        // Archived site: no longer acting as site foreman
        $this->db->executeStatement('UPDATE tempo.site SET archived_at = now() WHERE id = ?', [self::SITE_A]);
        self::assertFalse($actors->forPerson(self::FOREMAN)->actsAsSiteForeman());
    }

    public function testStandInGivesTheRoleForThePeriod(): void
    {
        $this->db->insert('tempo.stand_in', [
            'represented_role' => 'payroll', 'standing_in_role' => 'accounting', 'enabled_by' => self::MANAGEMENT,
            'valid_from' => (new \DateTimeImmutable('-1 day'))->format('Y-m-d'), 'valid_to' => (new \DateTimeImmutable('+1 day'))->format('Y-m-d'),
        ]);

        $actor = self::getContainer()->get(ActorFactory::class)->forPerson(self::ACCOUNTING);
        self::assertSame(['accounting', 'payroll'], $actor->roles);
        self::assertTrue(self::getContainer()->get(AccessDecider::class)->can($actor, Permission::PayrollHours));

        $this->session->activate(Channel::Office);
        $this->session->identify(self::ACCOUNTING, Channel::Office);
        self::assertTrue((bool) $this->db->fetchOne("SELECT tempo.has_role('payroll')"));
        self::assertSame('accounting,payroll', $this->db->fetchOne("SELECT current_setting('app.role')"));
        $this->session->clear();

        $this->db->executeStatement('UPDATE tempo.stand_in SET ended_at = now()');
        self::assertSame(['accounting'], self::getContainer()->get(ActorFactory::class)->forPerson(self::ACCOUNTING)->roles);
    }

    public function testWritesFollowTheRightsTable(): void
    {
        $this->session->activate(Channel::Office);
        $this->session->identify(self::PAYROLL, Channel::Office);
        $this->db->insert('tempo.site', ['cost_center' => '26001']); // sites.manage
        $this->db->insert('tempo.person_working_time', ['person_id' => self::WORKER, 'valid_from' => '2026-01-01', 'target_mon_thu' => '8.5', 'target_fri' => '7']); // staff.manage
        self::assertSame(1, self::integer($this->db->fetchOne('SELECT count(*) FROM tempo.person_working_time')));
        $this->session->clear();

        // The worker reads the own working time, nobody else's, and changes nothing
        $this->db->insert('tempo.person_working_time', ['person_id' => self::FOREMAN, 'valid_from' => '2026-01-01', 'target_mon_thu' => '8.5', 'target_fri' => '7']);
        $this->session->activate(Channel::Mobile);
        $this->session->identify(self::WORKER, Channel::Mobile);
        self::assertSame(1, self::integer($this->db->fetchOne('SELECT count(*) FROM tempo.person_working_time')));
        self::assertSame(0, $this->db->executeStatement("UPDATE tempo.site SET description = 'x'"));

        $this->expectException(DriverException::class);
        $this->db->insert('tempo.site', ['cost_center' => '26002']);
    }

    public function testSettings(): void
    {
        $settings = new DbalSettings($this->db);
        self::assertSame(14, $settings->int('invitation_valid_days', 0));
        self::assertSame('180', $settings->string('absence_cost_center_wage_earner', ''));
        self::assertEquals(['after_hours' => 2, 'latest' => '20:00'], $settings->get('reminder_end_open'));
        self::assertNull($settings->get('unknown'));
    }
}
