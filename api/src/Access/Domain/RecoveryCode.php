<?php

declare(strict_types=1);

namespace App\Access\Domain;

/**
 * One-time code for the office when the phone with the authenticator app is lost (tempo.recovery_code).
 * Shown once after setting up the second factor; stored only as SHA-256 (50 random bits, sign-in is throttled and locked).
 */
class RecoveryCode
{
    public const COUNT = 10;
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    private ?\DateTimeImmutable $usedAt = null;
    private ?\DateTimeImmutable $revokedAt = null;

    private function __construct(
        private string $id,
        private string $personId,
        private string $codeHash,
        private \DateTimeImmutable $createdAt,
    ) {
    }

    /** @return array{self, string} the code and its plain text (format XXXXX-XXXXX) */
    public static function generate(string $id, string $personId, \DateTimeImmutable $now): array
    {
        $plain = '';
        for ($i = 0; $i < 10; ++$i) {
            $plain .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
        }
        $plain = substr($plain, 0, 5).'-'.substr($plain, 5);

        return [new self($id, $personId, self::hash($plain), $now), $plain];
    }

    public static function normalize(string $code): string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');

        return \strlen($clean) === 10 ? substr($clean, 0, 5).'-'.substr($clean, 5) : $clean;
    }

    public static function looksLikeRecoveryCode(string $code): bool
    {
        return (bool) preg_match('/^[A-Z0-9]{5}-[A-Z0-9]{5}$/', self::normalize($code));
    }

    public static function hash(string $code): string
    {
        return hash('sha256', 'tempo-recovery:'.self::normalize($code));
    }

    public function matches(string $code): bool
    {
        return $this->isOpen() && hash_equals($this->codeHash, self::hash($code));
    }

    public function use(\DateTimeImmutable $now): void
    {
        $this->usedAt ??= $now;
    }

    public function revoke(\DateTimeImmutable $now): void
    {
        $this->revokedAt ??= $now;
    }

    public function isOpen(): bool
    {
        return $this->usedAt === null && $this->revokedAt === null;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function personId(): string
    {
        return $this->personId;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
