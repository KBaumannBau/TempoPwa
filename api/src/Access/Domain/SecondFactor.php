<?php

declare(strict_types=1);

namespace App\Access\Domain;

/**
 * Second factor at the office (table tempo.second_factor, ADR 0005): a TOTP secret in an authenticator app.
 * Created unconfirmed at the first office sign-in and confirmed by the first correct code.
 */
class SecondFactor
{
    public const KIND_TOTP = 'totp';

    private ?\DateTimeImmutable $confirmedAt = null;
    private ?\DateTimeImmutable $removedAt = null;
    private ?int $lastUsedStep = null;
    /** Encrypted with SecretBox; Doctrine reads bytea as a stream */
    private mixed $totpSecret;

    private function __construct(
        private string $id,
        private string $personId,
        private string $kind,
        string $sealedSecret,
        private ?string $label,
        private \DateTimeImmutable $createdAt,
    ) {
        $this->totpSecret = $sealedSecret;
    }

    public static function startTotp(string $id, string $personId, string $sealedSecret, \DateTimeImmutable $now): self
    {
        return new self($id, $personId, self::KIND_TOTP, $sealedSecret, 'Authenticator-App', $now);
    }

    /** Checks a code and remembers its step, so the same code cannot be used twice. */
    public function verify(SecretBox $box, string $code, \DateTimeImmutable $now): bool
    {
        if ($this->removedAt !== null) {
            return false;
        }
        $secret = $box->open($this->sealedSecret());
        $step = $secret === null ? null : Totp::verify($secret, $code, $now, $this->lastUsedStep);
        if ($step === null) {
            return false;
        }
        $this->lastUsedStep = $step;
        $this->confirmedAt ??= $now;

        return true;
    }

    /** False if the key cannot be decrypted (TOTP_ENCRYPTION_KEY changed) */
    public function isReadable(SecretBox $box): bool
    {
        return $box->open($this->sealedSecret()) !== null;
    }

    public function remove(\DateTimeImmutable $now): void
    {
        $this->removedAt ??= $now;
    }

    public function isConfirmed(): bool
    {
        return $this->confirmedAt !== null && $this->removedAt === null;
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

    public function label(): ?string
    {
        return $this->label;
    }

    public function kind(): string
    {
        return $this->kind;
    }

    private function sealedSecret(): string
    {
        if (\is_resource($this->totpSecret)) {
            $this->totpSecret = (string) stream_get_contents($this->totpSecret);
        }

        return \is_string($this->totpSecret) ? $this->totpSecret : '';
    }
}
