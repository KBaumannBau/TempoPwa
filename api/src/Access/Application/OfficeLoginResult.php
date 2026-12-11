<?php

declare(strict_types=1);

namespace App\Access\Application;

/** Either an office session started, or the person used the letter and must set an own password first. */
final readonly class OfficeLoginResult
{
    private function __construct(
        public string $personId,
        public ?OfficeSignIn $signIn,
        public ?RegistrationTicket $registration,
    ) {
    }

    public static function signedIn(OfficeSignIn $signIn): self
    {
        return new self($signIn->personId, $signIn, null);
    }

    public static function passwordChangeRequired(string $personId, RegistrationTicket $ticket): self
    {
        return new self($personId, null, $ticket);
    }

    public function isPasswordChangeRequired(): bool
    {
        return $this->registration !== null;
    }
}
