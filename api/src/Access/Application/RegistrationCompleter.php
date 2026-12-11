<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\InvitationRepository;
use App\Access\Domain\LoginRejected;
use App\Access\Domain\OneTimePassword;
use App\Access\Domain\PasswordHasher;
use App\Access\Domain\PasswordPolicy;

/**
 * The first own password after the letter, the same on the phone and at the office: checks the letter and the
 * password rules, activates the account and redeems the letter. The caller signs in and commits.
 */
final readonly class RegistrationCompleter
{
    public function __construct(
        private AccountRepository $accounts,
        private InvitationRepository $invitations,
        private PasswordHasher $hasher,
    ) {
    }

    /** @throws LoginRejected */
    public function complete(RegistrationTicket $ticket, #[\SensitiveParameter] string $newPassword, \DateTimeImmutable $now): Account
    {
        $invitation = $this->invitations->find($ticket->invitationId);
        if ($invitation === null || !$invitation->isOpen()) {
            throw LoginRejected::registrationExpired();
        }
        if ($invitation->isExpired($now)) {
            throw LoginRejected::oneTimePasswordExpired();
        }
        $account = $this->accounts->findByPersonId($invitation->personId()) ?? throw LoginRejected::registrationExpired();
        $account->assertCanSignIn($now);

        $violation = PasswordPolicy::violation($newPassword, [$account->username()->value]);
        if ($violation === null && $this->hasher->verify($invitation->secretHash(), OneTimePassword::normalize($newPassword))) {
            $violation = 'Bitte ein neues Passwort wählen, nicht das aus dem Brief oder das bisherige.';
        }
        if ($violation !== null) {
            throw LoginRejected::passwordPolicyViolated($violation);
        }

        $account->completeRegistration($this->hasher->hash($newPassword), $ticket->language, $now);
        $invitation->redeem($now);

        return $account;
    }
}
