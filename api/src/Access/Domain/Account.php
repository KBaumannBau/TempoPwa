<?php

declare(strict_types=1);

namespace App\Access\Domain;

/**
 * Access of one person to the app (aggregate root, table tempo.account).
 * Holds the password hash and the temporary lock after too many failed attempts.
 */
class Account
{
    public const MAX_FAILED_ATTEMPTS = 5;
    private const LOCK_DURATION = 'PT15M';

    private string $username;
    private ?string $passwordHash = null;
    private ?string $email = null;
    private int $failedAttempts = 0;
    private ?\DateTimeImmutable $lockedUntil = null;
    private ?\DateTimeImmutable $registeredAt = null;

    private function __construct(
        private string $personId,
        Username $username,
        private AccountStatus $status,
        private Language $language,
        private \DateTimeImmutable $updatedAt,
    ) {
        $this->username = $username->value;
    }

    public static function invite(string $personId, Username $username, Language $language, \DateTimeImmutable $now, ?string $email = null): self
    {
        $account = new self($personId, $username, AccountStatus::Invited, $language, $now);
        $account->email = $email;

        return $account;
    }

    /** Person created by the office, no letter yet (status none); the letter makes it invited */
    public static function prepare(string $personId, Username $username, Language $language, \DateTimeImmutable $now, ?string $email = null): self
    {
        $account = new self($personId, $username, AccountStatus::None, $language, $now);
        $account->email = $email;

        return $account;
    }

    /** Office e-mail changed by the staff office; null removes the office sign-in by e-mail */
    public function changeEmail(?string $email, \DateTimeImmutable $now): void
    {
        if ($email !== $this->email) {
            $this->email = $email;
            $this->updatedAt = $now;
        }
    }

    public function personId(): string
    {
        return $this->personId;
    }

    public function username(): Username
    {
        return Username::fromString($this->username);
    }

    public function status(): AccountStatus
    {
        return $this->status;
    }

    public function language(): Language
    {
        return $this->language;
    }

    public function passwordHash(): ?string
    {
        return $this->passwordHash;
    }

    /** @throws LoginRejected */
    public function assertCanSignIn(\DateTimeImmutable $now): void
    {
        if ($this->status === AccountStatus::Locked) {
            throw LoginRejected::accountLocked();
        }
        if ($this->lockedUntil !== null && $this->lockedUntil > $now) {
            throw LoginRejected::temporarilyLocked($this->lockedUntil);
        }
    }

    /** E-mail for the office sign-in (ADR 0005); set by the office when the person is created */
    public function email(): ?string
    {
        return $this->email;
    }

    /**
     * Counts a wrong password (or a wrong code of the second factor) and returns the rejection to throw
     * (after the change has been saved). Password and code share the 5 attempts.
     */
    public function recordFailedAttempt(\DateTimeImmutable $now, bool $code = false): LoginRejected
    {
        ++$this->failedAttempts;
        $this->updatedAt = $now;
        if ($this->failedAttempts >= self::MAX_FAILED_ATTEMPTS) {
            $this->failedAttempts = 0;
            $this->lockedUntil = $now->add(new \DateInterval(self::LOCK_DURATION));

            return LoginRejected::temporarilyLocked($this->lockedUntil);
        }

        $remaining = self::MAX_FAILED_ATTEMPTS - $this->failedAttempts;

        return $code ? LoginRejected::invalidCode($remaining) : LoginRejected::invalidCredentials($remaining);
    }

    public function recordSuccessfulSignIn(\DateTimeImmutable $now): void
    {
        $this->failedAttempts = 0;
        $this->lockedUntil = null;
        $this->updatedAt = $now;
    }

    /** First own password after the letter: the account becomes active. */
    public function completeRegistration(string $passwordHash, Language $language, \DateTimeImmutable $now): void
    {
        $this->passwordHash = $passwordHash;
        $this->status = AccountStatus::Active;
        $this->language = $language;
        $this->registeredAt ??= $now;
        $this->recordSuccessfulSignIn($now);
    }

    /** A new letter invalidates the current password (forgotten password, new phone without password). */
    public function prepareForNewLetter(\DateTimeImmutable $now): void
    {
        if ($this->status === AccountStatus::Locked) {
            throw LoginRejected::accountLocked();
        }
        $this->passwordHash = null;
        $this->status = AccountStatus::Invited;
        $this->updatedAt = $now;
    }

    /**
     * Locked by the office (left the company, misuse): no sign-in until unlocked. Devices and office sessions are
     * ended by the caller (UserAdministration).
     */
    public function lock(\DateTimeImmutable $now): void
    {
        $this->status = AccountStatus::Locked;
        $this->updatedAt = $now;
    }

    /** Back to active (with own password) or invited (still waiting for the letter); the failed attempts start anew. */
    public function unlock(\DateTimeImmutable $now): void
    {
        if ($this->status !== AccountStatus::Locked) {
            return;
        }
        $this->status = $this->passwordHash !== null ? AccountStatus::Active : AccountStatus::Invited;
        $this->failedAttempts = 0;
        $this->lockedUntil = null;
        $this->updatedAt = $now;
    }

    public function rehashPassword(string $passwordHash, \DateTimeImmutable $now): void
    {
        $this->passwordHash = $passwordHash;
        $this->updatedAt = $now;
    }
}
