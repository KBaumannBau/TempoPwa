<?php

declare(strict_types=1);

namespace App\Tests\Access\Domain;

use App\Access\Domain\RecoveryCode;
use App\Access\Domain\Totp;
use App\Access\Infrastructure\Security\SodiumSecretBox;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TotpTest extends TestCase
{
    /** @return iterable<array{int, string}> RFC 6238 appendix B (SHA-1), last 6 digits */
    public static function rfcVectors(): iterable
    {
        yield [59, '287082'];
        yield [1111111109, '081804'];
        yield [1234567890, '005924'];
        yield [2000000000, '279037'];
    }

    #[DataProvider('rfcVectors')]
    public function testMatchesTheRfcVectors(int $time, string $code): void
    {
        $secret = Totp::base32Encode('12345678901234567890');
        self::assertSame($code, Totp::codeAt($secret, intdiv($time, 30)));
    }

    public function testAcceptsOneStepDriftAndRefusesReplay(): void
    {
        $secret = Totp::generateSecret();
        $now = new \DateTimeImmutable('@1800000000');
        $step = Totp::step($now);

        self::assertSame($step - 1, Totp::verify($secret, Totp::codeAt($secret, $step - 1), $now));
        self::assertSame($step + 1, Totp::verify($secret, Totp::codeAt($secret, $step + 1), $now));
        self::assertNull(Totp::verify($secret, Totp::codeAt($secret, $step + 2), $now));
        self::assertNull(Totp::verify($secret, Totp::codeAt($secret, $step), $now, lastUsedStep: $step));
        self::assertNull(Totp::verify($secret, 'abcdef', $now));
        self::assertSame($step, Totp::verify($secret, substr_replace(Totp::codeAt($secret, $step), ' ', 3, 0), $now));
    }

    public function testBase32RoundTrip(): void
    {
        $bytes = random_bytes(20);
        self::assertSame($bytes, Totp::base32Decode(Totp::base32Encode($bytes)));
        self::assertSame(32, \strlen(Totp::generateSecret()));
    }

    public function testSecretBoxOpensOnlyWithTheSameKey(): void
    {
        $a = str_repeat('a1', 32);
        $sealed = (new SodiumSecretBox($a))->seal('JBSWY3DPEHPK3PXP');
        self::assertStringNotContainsString('JBSWY3DPEHPK3PXP', $sealed);
        self::assertSame('JBSWY3DPEHPK3PXP', (new SodiumSecretBox($a))->open($sealed));
        self::assertNull((new SodiumSecretBox(str_repeat('b2', 32)))->open($sealed));
    }

    public function testSecretBoxRefusesAWeakKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SodiumSecretBox('change-me');
    }

    public function testRecoveryCodeFormatAndMatching(): void
    {
        [$code, $plain] = RecoveryCode::generate('id', 'person', new \DateTimeImmutable());
        self::assertMatchesRegularExpression('/^[A-Z2-9]{5}-[A-Z2-9]{5}$/', $plain);
        self::assertTrue($code->matches(strtolower(str_replace('-', ' ', $plain))));
        $code->use(new \DateTimeImmutable());
        self::assertFalse($code->matches($plain));
    }
}
