<?php

declare(strict_types=1);

namespace App\Tests\Authorization;

use App\Access\Infrastructure\Security\AuthenticatedOfficeUser;
use App\Access\Infrastructure\Security\AuthenticatedUser;
use App\Authorization\Application\AccessDecider;
use App\Authorization\Application\ActorFactory;
use App\Authorization\Domain\DefaultRights;
use App\Authorization\Domain\Target;
use App\Authorization\Infrastructure\Security\CurrentActor;
use App\Authorization\Infrastructure\Security\PermissionVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class PermissionVoterTest extends TestCase
{
    private PermissionVoter $voter;

    protected function setUp(): void
    {
        $sites = new FakeSites(['buerger' => ['site-a']]);
        $roles = new FakeRoles(['buerger' => ['site_manager'], 'weber' => ['payroll'], 'stefan' => ['skilled_worker']]);
        $this->voter = new PermissionVoter(new AccessDecider(new DefaultRights(), $sites), new CurrentActor(new ActorFactory($roles, $sites)));
    }

    public function testPermissionWithAndWithoutTarget(): void
    {
        $office = new UsernamePasswordToken(new AuthenticatedOfficeUser('buerger', 's1', new \DateTimeImmutable('+1 hour')), 'api', ['ROLE_OFFICE']);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter->vote($office, null, ['costs.view']));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter->vote($office, Target::site('site-a'), ['costs.view']));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote($office, Target::site('site-b'), ['costs.view']));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote($office, null, ['payroll.hours']));
    }

    public function testActions(): void
    {
        $phone = new UsernamePasswordToken(new AuthenticatedUser('stefan', 'd1'), 'api', ['ROLE_DEVICE']);
        $payroll = new UsernamePasswordToken(new AuthenticatedOfficeUser('weber', 's2', new \DateTimeImmutable('+1 hour')), 'api', ['ROLE_OFFICE']);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter->vote($phone, null, ['action:clock']));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote($phone, null, ['action:createExport']));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->voter->vote($payroll, null, ['action:createExport']));
    }

    public function testAnonymousIsDeniedAndOtherAttributesAreLeftAlone(): void
    {
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote(new NullToken(), null, ['office.use']));
        self::assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter->vote(new NullToken(), null, ['ROLE_OFFICE']));
    }
}
