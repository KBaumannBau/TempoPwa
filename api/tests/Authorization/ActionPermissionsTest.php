<?php

declare(strict_types=1);

namespace App\Tests\Authorization;

use App\Authorization\Domain\ActionPermissions;
use App\Authorization\Domain\DefaultRights;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Like TempoVibe schutz.test.ts: every checked action has a role that may and one that may not. */
final class ActionPermissionsTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function actions(): iterable
    {
        foreach (array_keys(ActionPermissions::ACTIONS) as $action) {
            yield $action => [$action];
        }
    }

    #[DataProvider('actions')]
    public function testSomeRoleMayAndSomeRoleMayNot(string $action): void
    {
        $permissions = ActionPermissions::for($action) ?? [];
        self::assertNotSame([], $permissions);

        $allowed = array_filter(array_keys(DefaultRights::ROLES), static fn (string $role): bool => array_any($permissions, static fn ($p): bool => DefaultRights::of($role, $p) !== null));
        self::assertNotEmpty($allowed, "$action: at least one role may");
        self::assertLessThan(\count(DefaultRights::ROLES), \count($allowed), "$action: at least one role may not");
    }

    /**
     * The cases of TempoVibe schutz.test.ts for the operations of phase 1 (master data, staff, sites, clocking).
     *
     * @return iterable<string, array{string, string, bool}>
     */
    public static function casesOfTempoVibe(): iterable
    {
        // "Büro ändert Stammdaten", "Polier ändert keine Stammdaten"
        yield 'payroll changes a person' => ['payroll', 'changePerson', true];
        yield 'site foreman changes no person' => ['site_foreman', 'changePerson', false];
        yield 'site foreman creates no site' => ['site_foreman', 'createSite', false];
        yield 'payroll creates a site' => ['payroll', 'createSite', true];
        // "Oberbauleitung ändert nur „ab dem 1. Tag“, keine anderen Stammdaten"
        yield 'senior site manager sets sick note from day one' => ['senior_site_manager', 'changeSickNoteDayOne', true];
        yield 'senior site manager changes no person' => ['senior_site_manager', 'changePerson', false];
        // Sites: all management levels (TempoVibe rechte.ts, baustellen.verwalten)
        yield 'senior site manager manages sites' => ['senior_site_manager', 'createSite', true];
        // "Büro und Einkauf stempeln, Geschäftsleitung und Admin nicht"
        yield 'payroll clocks' => ['payroll', 'clock', true];
        yield 'purchasing clocks' => ['purchasing', 'clock', true];
        yield 'management does not clock' => ['management', 'clock', false];
        yield 'admin does not clock' => ['admin', 'clock', false];
    }

    #[DataProvider('casesOfTempoVibe')]
    public function testCasesOfTempoVibe(string $role, string $action, bool $may): void
    {
        $permissions = ActionPermissions::for($action) ?? [];
        self::assertNotSame([], $permissions, $action);
        self::assertSame($may, array_any($permissions, static fn ($p): bool => DefaultRights::of($role, $p) !== null), "$role $action");
    }
}
