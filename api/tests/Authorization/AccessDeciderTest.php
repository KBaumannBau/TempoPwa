<?php

declare(strict_types=1);

namespace App\Tests\Authorization;

use App\Authorization\Application\AccessDecider;
use App\Authorization\Application\ActorFactory;
use App\Authorization\Domain\Actor;
use App\Authorization\Domain\DefaultRights;
use App\Authorization\Domain\Permission;
use App\Authorization\Domain\Scope;
use App\Authorization\Domain\Target;
use PHPUnit\Framework\TestCase;

final class AccessDeciderTest extends TestCase
{
    private AccessDecider $decider;

    protected function setUp(): void
    {
        $this->decider = new AccessDecider(new DefaultRights(), new FakeSites(['buerger' => ['site-a']]));
    }

    public function testWithoutTargetItCountsWhetherTheRoleMayAtAll(): void
    {
        self::assertTrue($this->decider->can(new Actor('weber', ['payroll']), Permission::PayrollHours));
        self::assertFalse($this->decider->can(new Actor('accounting', ['accounting']), Permission::PayrollHours), 'proposal A: no payroll for accounting');
        self::assertTrue($this->decider->can(new Actor('buerger', ['site_manager']), Permission::CostsView), 'own sites: allowed at all');
        self::assertFalse($this->decider->can(new Actor('gl', ['management']), Permission::AppWorker), 'management records no hours');
    }

    public function testOwnSitesOnlyOnOwnSites(): void
    {
        $siteManager = new Actor('buerger', ['site_manager']);

        self::assertTrue($this->decider->can($siteManager, Permission::CostsView, Target::site('site-a')));
        self::assertFalse($this->decider->can($siteManager, Permission::CostsView, Target::site('site-b')));
        self::assertTrue($this->decider->can(new Actor('gruber', ['senior_site_manager']), Permission::CostsView, Target::site('site-b')), 'all sites');
    }

    public function testSeveralRolesGetTheWidestScope(): void
    {
        $actor = new Actor('both', ['site_manager', 'purchasing']);

        self::assertSame(Scope::All, $this->decider->scope($actor, Permission::CostsView));
        self::assertTrue($this->decider->can($actor, Permission::CostsView, Target::site('site-b')));
        self::assertSame(Scope::All, Scope::OwnSites->widest(Scope::All));
        self::assertSame(Scope::OwnSites, Scope::OwnSites->widest(Scope::Self));
    }

    public function testActionNeedsOneOfItsPermissionsAndOnSitesAllOfThem(): void
    {
        $siteManager = new Actor('buerger', ['site_manager']);

        self::assertTrue($this->decider->canAct($siteManager, 'assign', ['site-a']));
        self::assertFalse($this->decider->canAct($siteManager, 'assign', ['site-a', 'site-b']));
        self::assertTrue($this->decider->canAct(new Actor('gruber', ['senior_site_manager']), 'assign', ['site-b']));
        self::assertTrue($this->decider->canAct(new Actor('brunner', ['admin']), 'createPerson'), 'admin via office.admin');
        self::assertTrue($this->decider->canAct(new Actor('weber', ['payroll']), 'createPerson'), 'payroll via staff.manage');
        self::assertFalse($this->decider->canAct(new Actor('stefan', ['skilled_worker']), 'createPerson'));
    }

    public function testUnknownActionIsAProgrammingError(): void
    {
        $this->expectException(\LogicException::class);
        $this->decider->canAct(new Actor('gl', ['management']), 'doesNotExist');
    }

    public function testForemanResponsibleForASiteActsAsSiteForeman(): void
    {
        $factory = new ActorFactory(new FakeRoles(['kern' => ['foreman'], 'other' => ['foreman']]), new FakeSites([], ['kern']));

        $responsible = $factory->forPerson('kern');
        self::assertTrue($responsible->actsAsSiteForeman());
        self::assertTrue($this->decider->can($responsible, Permission::AppSiteForeman));
        self::assertTrue($this->decider->can($responsible, Permission::OfficeUse));

        $plain = $factory->forPerson('other');
        self::assertFalse($plain->actsAsSiteForeman());
        self::assertFalse($this->decider->can($plain, Permission::AppSiteForeman));
        self::assertTrue($this->decider->can($plain, Permission::AppWorker));
    }

    public function testPermissionsListOnlyWhatIsAllowedWithScope(): void
    {
        $permissions = $this->decider->permissions(new Actor('buerger', ['site_manager']));

        self::assertSame('own_sites', $permissions['costs.view']);
        self::assertSame('all', $permissions['app.site_manager']);
        self::assertArrayNotHasKey('payroll.hours', $permissions);
    }
}
