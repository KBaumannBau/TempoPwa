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
}
