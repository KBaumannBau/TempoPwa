<?php

declare(strict_types=1);

namespace App\Tests\Access\Domain;

use App\Access\Domain\OfficeSession;
use App\Access\Domain\OfficeSessionKey;
use PHPUnit\Framework\TestCase;

final class OfficeSessionTest extends TestCase
{
    private const PERSON = '00000000-0000-4000-8000-000000001001';

    public function testEndsAfterThirtyMinutesWithoutRequest(): void
    {
        $start = new \DateTimeImmutable('2026-12-11 08:00:00');
        $session = OfficeSession::start(OfficeSessionKey::generate(), self::PERSON, $start);

        self::assertEquals(new \DateTimeImmutable('2026-12-11 08:30:00'), $session->endsAt());
        self::assertFalse($session->endIfStale($start->modify('+29 minutes')));
        self::assertTrue($session->endIfStale($start->modify('+30 minutes')));
        self::assertFalse($session->isOpen());
    }

    public function testActivityMovesTheEndUpToTenHours(): void
    {
        $start = new \DateTimeImmutable('2026-12-11 08:00:00');
        $session = OfficeSession::start(OfficeSessionKey::generate(), self::PERSON, $start);

        self::assertFalse($session->touch($start->modify('+30 seconds')), 'not written more than once a minute');
        for ($minutes = 20; $minutes < 600; $minutes += 20) {
            self::assertFalse($session->endIfStale($start->modify("+{$minutes} minutes")));
            self::assertTrue($session->touch($start->modify("+{$minutes} minutes")));
        }
        self::assertEquals(new \DateTimeImmutable('2026-12-11 18:00:00'), $session->endsAt());
        self::assertTrue($session->endIfStale($start->modify('+10 hours')));
    }

    public function testSignOutAndKeyCheck(): void
    {
        $key = OfficeSessionKey::generate();
        $session = OfficeSession::start($key, self::PERSON, new \DateTimeImmutable());

        self::assertTrue($session->matches(OfficeSessionKey::fromToken($key->token()) ?? self::fail('token')));
        self::assertFalse($session->matches(OfficeSessionKey::generate()));

        $session->signOut(new \DateTimeImmutable());
        self::assertFalse($session->isOpen());
    }
}
