<?php

declare(strict_types=1);

namespace App\Access\Domain;

/**
 * Sign-in at an office computer (table tempo.office_session, ADR 0005). Unlike the phone (Device) it is short:
 * it ends after 30 minutes without a request and after 10 hours at the latest. A person may have several
 * office sessions; signing in at the office never touches the phone.
 */
class OfficeSession
{
    public const IDLE_TIMEOUT_SECONDS = 1800;
    public const MAX_DURATION_SECONDS = 36000;
    /** Do not write on every request; a minute is precise enough for the idle timeout */
    private const TOUCH_INTERVAL_SECONDS = 60;

    private \DateTimeImmutable $lastActivityAt;
    private \DateTimeImmutable $expiresAt;
    private ?\DateTimeImmutable $endedAt = null;
    private ?OfficeSessionEnd $endReason = null;

    private function __construct(
        private string $id,
        private string $personId,
        private string $keyHash,
        private \DateTimeImmutable $startedAt,
        /** When the second factor was checked (ADR 0005 step 4) */
        private ?\DateTimeImmutable $secondFactorAt = null,
    ) {
        $this->lastActivityAt = $startedAt;
        $this->expiresAt = $startedAt->modify('+'.self::MAX_DURATION_SECONDS.' seconds');
    }

    public static function start(OfficeSessionKey $key, string $personId, \DateTimeImmutable $now, ?\DateTimeImmutable $secondFactorAt = null): self
    {
        return new self($key->sessionId, $personId, $key->hash(), $now, $secondFactorAt);
    }

    public function secondFactorAt(): ?\DateTimeImmutable
    {
        return $this->secondFactorAt;
    }

    public function endReason(): ?OfficeSessionEnd
    {
        return $this->endReason;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function personId(): string
    {
        return $this->personId;
    }

    public function matches(OfficeSessionKey $key): bool
    {
        return $key->sessionId === $this->id && hash_equals($this->keyHash, $key->hash());
    }

    public function isOpen(): bool
    {
        return $this->endedAt === null;
    }

    /** End of the session if nothing happens until then: idle timeout, capped by the maximum duration. */
    public function endsAt(): \DateTimeImmutable
    {
        return min($this->lastActivityAt->modify('+'.self::IDLE_TIMEOUT_SECONDS.' seconds'), $this->expiresAt);
    }

    /** Ends the session when the idle timeout or the maximum duration has passed; returns true if it ended now. */
    public function endIfStale(\DateTimeImmutable $now): bool
    {
        if (!$this->isOpen()) {
            return false;
        }
        if ($now >= $this->expiresAt) {
            $this->end($now, OfficeSessionEnd::Expired);

            return true;
        }
        if ($now >= $this->endsAt()) {
            $this->end($now, OfficeSessionEnd::Idle);

            return true;
        }

        return false;
    }

    /** Remembers the request for the idle timeout; returns true if it was written. */
    public function touch(\DateTimeImmutable $now): bool
    {
        if (!$this->isOpen() || $this->lastActivityAt->modify('+'.self::TOUCH_INTERVAL_SECONDS.' seconds') > $now) {
            return false;
        }
        $this->lastActivityAt = $now;

        return true;
    }

    public function signOut(\DateTimeImmutable $now): void
    {
        if ($this->isOpen()) {
            $this->end($now, OfficeSessionEnd::SignedOut);
        }
    }

    /** Ended by the admin (access locked, second factor reset): the next request needs a new sign-in. */
    public function revoke(\DateTimeImmutable $now): void
    {
        if ($this->isOpen()) {
            $this->end($now, OfficeSessionEnd::Revoked);
        }
    }

    private function end(\DateTimeImmutable $now, OfficeSessionEnd $reason): void
    {
        $this->endedAt = $now;
        $this->endReason = $reason;
    }
}
