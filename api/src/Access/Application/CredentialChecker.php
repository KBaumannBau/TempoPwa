<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\InvitationRepository;
use App\Access\Domain\LoginRejected;
use App\Access\Domain\OneTimePassword;
use App\Access\Domain\PasswordHasher;
use App\Access\Domain\Username;
use Psr\Log\LoggerInterface;

/**
 * Checks username and password, the same for phone and office (one account, one password, ADR 0005):
 * client throttle, lock after 5 wrong attempts, own password or one-time password from the letter.
 * A wrong password is saved and thrown here; on success the caller commits together with its own changes.
 */
final readonly class CredentialChecker
{
    public function __construct(
        private AccountRepository $accounts,
        private InvitationRepository $invitations,
        private PasswordHasher $hasher,
        private LoginThrottle $throttle,
        private UnitOfWork $unitOfWork,
        private LoggerInterface $logger,
    ) {
    }

    /** @throws LoginRejected */
    public function check(string $username, #[\SensitiveParameter] string $password, string $clientKey, \DateTimeImmutable $now): CheckedCredentials
    {
        $this->throttle->consume($clientKey, $now);

        $name = Username::tryFromString($username);
        $account = $name !== null ? $this->accounts->findByUsername($name) : null;
        if ($account === null) {
            // Same amount of work as for a known user, so usernames cannot be probed by response time
            $this->hasher->hash($password);
            $this->logger->notice('Access: sign-in with unknown username');

            throw LoginRejected::invalidCredentials(Account::MAX_FAILED_ATTEMPTS - 1);
        }

        $account->assertCanSignIn($now);

        $hash = $account->passwordHash();
        if ($hash !== null && $this->hasher->verify($hash, $password)) {
            if ($this->hasher->needsRehash($hash)) {
                $account->rehashPassword($this->hasher->hash($password), $now);
            }
            $account->recordSuccessfulSignIn($now);

            return CheckedCredentials::ownPassword($account);
        }

        $invitation = $this->invitations->findOpenForPerson($account->personId());
        if ($invitation !== null && $this->hasher->verify($invitation->secretHash(), OneTimePassword::normalize($password))) {
            if ($invitation->isExpired($now)) {
                throw LoginRejected::oneTimePasswordExpired();
            }
            $account->recordSuccessfulSignIn($now);

            return CheckedCredentials::oneTimePassword($account, $invitation);
        }

        $rejection = $account->recordFailedAttempt($now);
        $this->unitOfWork->commit();
        $this->logger->notice('Access: wrong password', ['person' => $account->personId(), 'reason' => $rejection->reason->value]);

        throw $rejection;
    }
}
