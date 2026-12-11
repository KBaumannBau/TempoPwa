<?php

declare(strict_types=1);

namespace App\Tests\Access\Domain;

use App\Access\Domain\Invitation;
use PHPUnit\Framework\TestCase;

final class InvitationTest extends TestCase
{
    private const ISSUED = '2026-12-01 10:00:00';

    public function testLetterIsValidFor14Days(): void
    {
        $letter = $this->letter();

        self::assertEquals(new \DateTimeImmutable('2026-12-15 10:00:00'), $letter->validUntil());
        self::assertFalse($letter->isExpired(new \DateTimeImmutable('2026-12-15 10:00:00')));
        self::assertTrue($letter->isExpired(new \DateTimeImmutable('2026-12-15 10:00:01')));
    }

    public function testLetterCanBeUsedOnce(): void
    {
        $letter = $this->letter();
        self::assertTrue($letter->isOpen());

        $letter->redeem(new \DateTimeImmutable('2026-12-02'));

        self::assertFalse($letter->isOpen());
    }

    public function testNewerLetterRevokesTheOlderOne(): void
    {
        $letter = $this->letter();

        $letter->revoke(new \DateTimeImmutable('2026-12-03'));

        self::assertFalse($letter->isOpen());
    }

    private function letter(): Invitation
    {
        return Invitation::issue('aaaaaaaa-0000-4000-8000-000000000001', '00000000-0000-4000-8000-000000001001', 'hash', null, new \DateTimeImmutable(self::ISSUED));
    }
}
