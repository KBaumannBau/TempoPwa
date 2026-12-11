<?php

declare(strict_types=1);

namespace App\Access\Application;

/**
 * After the password at the office: either the person used the letter and sets an own password first,
 * or the second factor is next (ADR 0005). The session starts only after the second factor.
 */
final readonly class OfficeLoginResult
{
    private function __construct(
        public string $personId,
        public ?RegistrationTicket $registration,
        public ?SecondFactorChallenge $challenge,
    ) {
    }

    public static function passwordChangeRequired(string $personId, RegistrationTicket $ticket): self
    {
        return new self($personId, $ticket, null);
    }

    public static function secondFactorRequired(SecondFactorChallenge $challenge): self
    {
        return new self($challenge->personId, null, $challenge);
    }

    public function isPasswordChangeRequired(): bool
    {
        return $this->registration !== null;
    }
}
