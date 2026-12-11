<?php

declare(strict_types=1);

namespace App\Tests\MasterData;

use App\MasterData\Domain\Site;
use App\MasterData\Domain\SiteAssignment;
use App\MasterData\Domain\SiteRole;
use PHPUnit\Framework\TestCase;

final class SiteTest extends TestCase
{
    public function testCreateLocateAndArchive(): void
    {
        $now = new \DateTimeImmutable('2026-12-11 10:00');
        $site = Site::create('00000000-0000-4000-8000-000000000001', ' 25050 ', 'Achleitnerstraße 8', '81545 München', null, true, '2520', null, $now);

        self::assertSame('25050', $site->costCenter());
        self::assertSame(Site::DEFAULT_RADIUS_METERS, $site->radiusMeters());
        $site->locate(48.1101234567, 11.6, 250);
        self::assertSame(48.110123, $site->latitude());
        self::assertSame(250, $site->radiusMeters());

        $site->archive('someone', $now);
        $site->archive('else', $now->modify('+1 day'));
        self::assertTrue($site->isArchived());
        self::assertSame('someone', $site->archivedBy(), 'archived once');
    }

    public function testCostCenterIsRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Site::create('00000000-0000-4000-8000-000000000001', ' ', null, null, null, true, null, null, new \DateTimeImmutable());
    }

    public function testAssignmentIsValidFromTheFirstToTheLastDay(): void
    {
        $assignment = SiteAssignment::grant('00000000-0000-4000-8000-000000000009', 'p', 's', SiteRole::SiteForeman, new \DateTimeImmutable('2026-12-01 15:00'), null, new \DateTimeImmutable());
        $assignment->end(new \DateTimeImmutable('2026-12-31'));

        self::assertFalse($assignment->isValidOn(new \DateTimeImmutable('2026-11-30')));
        self::assertTrue($assignment->isValidOn(new \DateTimeImmutable('2026-12-01 08:00')));
        self::assertTrue($assignment->isValidOn(new \DateTimeImmutable('2026-12-31 23:00')));
        self::assertFalse($assignment->isValidOn(new \DateTimeImmutable('2027-01-01')));

        $this->expectException(\InvalidArgumentException::class);
        $assignment->end(new \DateTimeImmutable('2026-11-01'));
    }
}
