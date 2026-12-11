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
        private SignInLog $signIns,
    ) {
    }

    /**
     * $login is the username (personnel number); with $allowEmail also an e-mail address (office).
     * With $completeSignIn false a correct password does not yet reset the failed attempts: the office does that
     * after the second factor, so a known password does not give unlimited code attempts.
     *
     * @throws LoginRejected
     */
    public function check(
        string $login,
        #[\SensitiveParameter] string $password,
        string $clientKey,
        \DateTimeImmutable $now,
        string $channel = SignInLog::MOBILE,
        bool $allowEmail = false,
        bool $completeSignIn = true,
    ): CheckedCredentials {
        $this->throttle->consume($clientKey, $now);

        $account = $this->find($login, $allowEmail);
        if ($account === null) {
            // Same amount of work as for a known user, so usernames cannot be probed by response time
            $this->hasher->hash($password);
            $this->logger->notice('Access: sign-in with unknown username');
            $this->signIns->record(null, $channel, SignInLog::FAILED, ['reason' => 'unknown_login']);

            throw LoginRejected::invalidCredentials(Account::MAX_FAILED_ATTEMPTS - 1);
        }

        try {
            $account->assertCanSignIn($now);
        } catch (LoginRejected $rejected) {
            $this->signIns->record($account->personId(), $channel, SignInLog::FAILED, ['reason' => $rejected->reason->value]);

            throw $rejected;
        }

        $hash = $account->passwordHash();
        if ($hash !== null && $this->hasher->verify($hash, $password)) {
            if ($this->hasher->needsRehash($hash)) {
                $account->rehashPassword($this->hasher->hash($password), $now);
            }
            if ($completeSignIn) {
                $account->recordSuccessfulSignIn($now);
            }

            return CheckedCredentials::ownPassword($account);
        }

        $invitation = $this->invitations->findOpenForPerson($account->personId());
        if ($invitation !== null && $this->hasher->verify($invitation->secretHash(), OneTimePassword::normalize($password))) {
            if ($invitation->isExpired($now)) {
                $this->signIns->record($account->personId(), $channel, SignInLog::FAILED, ['reason' => 'one_time_password_expired']);

                throw LoginRejected::oneTimePasswordExpired();
            }
            $account->recordSuccessfulSignIn($now);

            return CheckedCredentials::oneTimePassword($account, $invitation);
        }

        $rejection = $account->recordFailedAttempt($now);
        $this->unitOfWork->commit();
        $this->logger->notice('Access: wrong password', ['person' => $account->personId(), 'reason' => $rejection->reason->value]);
        $this->signIns->record($account->personId(), $channel, SignInLog::FAILED, ['reason' => $rejection->reason->value]);

        throw $rejection;
    }

    private function find(string $login, bool $allowEmail): ?Account
    {
        if ($allowEmail && str_contains($login, '@')) {
            return $this->accounts->findByEmail($login);
        }
        $name = Username::tryFromString($login);

        return $name !== null ? $this->accounts->findByUsername($name) : null;
    }
}
