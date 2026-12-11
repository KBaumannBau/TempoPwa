<?php

declare(strict_types=1);

namespace App\Tests\Authorization;

use App\Authorization\Domain\Permission;
use App\Authorization\Domain\DefaultRights;
use PHPUnit\Framework\TestCase;

final class DefaultRightsTest extends TestCase
{
    public function testEveryPermissionBelongsToSomeRole(): void
    {
        foreach (Permission::cases() as $permission) {
            $granted = array_filter(array_keys(DefaultRights::ROLES), static fn (string $role): bool => DefaultRights::of($role, $permission) !== null);
            self::assertNotEmpty($granted, $permission->value);
        }
    }

    public function testDecisionsOfTempoVibe(): void
    {
        // Decision 2 (09.12.2026): management and admin record no hours, purchasing does
        self::assertNull(DefaultRights::of('management', Permission::AppWorker));
        self::assertNull(DefaultRights::of('admin', Permission::AppWorker));
        self::assertNotNull(DefaultRights::of('purchasing', Permission::AppWorker));
        // Decision 1: senior site manager may open reports per person, purchasing may not
        self::assertNotNull(DefaultRights::of('senior_site_manager', Permission::ReportsPersonLink));
        self::assertNull(DefaultRights::of('purchasing', Permission::ReportsPersonLink));
        // Field workers have no office
        foreach (['skilled_worker', 'helper', 'foreman'] as $role) {
            self::assertNull(DefaultRights::of($role, Permission::OfficeUse), $role);
        }
    }
}
