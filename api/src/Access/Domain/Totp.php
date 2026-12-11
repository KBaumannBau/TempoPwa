<?php

declare(strict_types=1);

namespace App\Access\Domain;

/**
 * Time-based one-time passwords (RFC 6238 with RFC 4226): HMAC-SHA-1, 6 digits, 30 seconds, as every
 * authenticator app expects. A code is accepted one step before and after the current one (clock drift).
 */
final class Totp
{
    public const DIGITS = 6;
    public const PERIOD_SECONDS = 30;
    private const WINDOW = 1;
    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** New random secret (160 bit) in Base32 */
    public static function generateSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function step(\DateTimeImmutable $now): int
    {
        return intdiv($now->getTimestamp(), self::PERIOD_SECONDS);
    }

    public static function codeAt(string $base32Secret, int $step): string
    {
        $hash = hash_hmac('sha1', pack('J', $step), self::base32Decode($base32Secret), true);
        $offset = \ord($hash[19]) & 0x0F;
        $value = ((\ord($hash[$offset]) & 0x7F) << 24) | (\ord($hash[$offset + 1]) << 16) | (\ord($hash[$offset + 2]) << 8) | \ord($hash[$offset + 3]);

        return str_pad((string) ($value % 10 ** self::DIGITS), self::DIGITS, '0', \STR_PAD_LEFT);
    }

    /**
     * The step of the matching code, or null. Steps up to $lastUsedStep are refused (a code works only once).
     */
    public static function verify(string $base32Secret, string $code, \DateTimeImmutable $now, ?int $lastUsedStep = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (!preg_match('/^\d{'.self::DIGITS.'}$/', $code)) {
            return null;
        }
        $current = self::step($now);
        for ($step = $current - self::WINDOW; $step <= $current + self::WINDOW; ++$step) {
            if (($lastUsedStep === null || $step > $lastUsedStep) && hash_equals(self::codeAt($base32Secret, $step), $code)) {
                return $step;
            }
        }

        return null;
    }

    /** Link for the authenticator app (QR code): otpauth://totp/Issuer:account?secret=…&issuer=… */
    public static function uri(string $base32Secret, string $issuer, string $account): string
    {
        return 'otpauth://totp/'.rawurlencode($issuer).':'.rawurlencode($account)
            .'?secret='.$base32Secret.'&issuer='.rawurlencode($issuer)
            .'&algorithm=SHA1&digits='.self::DIGITS.'&period='.self::PERIOD_SECONDS;
    }

    public static function base32Encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(\ord($byte)), 8, '0', \STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::BASE32[(int) bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function base32Decode(string $base32): string
    {
        $base32 = strtoupper(preg_replace('/[\s=]/', '', $base32) ?? '');
        $bits = '';
        foreach (str_split($base32) as $char) {
            $index = strpos(self::BASE32, $char);
            if ($index === false) {
                throw new \InvalidArgumentException('Invalid Base32 secret.');
            }
            $bits .= str_pad(decbin($index), 5, '0', \STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (\strlen($chunk) === 8) {
                $out .= \chr((int) bindec($chunk));
            }
        }

        return $out;
    }
}
