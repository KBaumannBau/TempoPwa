<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\Account;
use App\Access\Domain\AccountRepository;
use App\Access\Domain\LoginRejected;
use App\Access\Domain\OfficeSession;
use App\Access\Domain\OfficeSessionKey;
use App\Access\Domain\OfficeSessionRepository;
use App\Access\Domain\RecoveryCode;
use App\Access\Domain\RecoveryCodeRepository;
use App\Access\Domain\SecondFactor;
use App\Access\Domain\SecondFactorRepository;
use App\Access\Domain\SecretBox;
use App\Access\Domain\Totp;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Uuid;

/**
 * Second factor at the office (ADR 0005 step 4): TOTP from an authenticator app, set up at the first office sign-in,
 * with 10 recovery codes. Wrong codes count like wrong passwords (5 attempts, then a lock of 15 minutes).
 */
final readonly class OfficeSecondFactor
{
    public const ISSUER = 'Tempo K. Baumann';

    public function __construct(
        private SecondFactorRepository $factors,
        private RecoveryCodeRepository $recoveryCodes,
        private AccountRepository $accounts,
        private OfficeSessionRepository $sessions,
        private SecretBox $box,
        private LoginThrottle $throttle,
        private UnitOfWork $unitOfWork,
        private SignInLog $signIns,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /** Next step after the password; the caller commits. A new setup replaces an unfinished one. */
    public function begin(Account $account, \DateTimeImmutable $now): SecondFactorChallenge
    {
        if ($this->factors->findConfirmedTotp($account->personId()) !== null) {
            return new SecondFactorChallenge($account->personId());
        }
        foreach ($this->factors->findUnconfirmed($account->personId()) as $unfinished) {
            $unfinished->remove($now);
        }
        $secret = Totp::generateSecret();
        $this->factors->add(SecondFactor::startTotp(Uuid::v7()->toRfc4122(), $account->personId(), $this->box->seal($secret), $now));

        return new SecondFactorChallenge($account->personId(), $secret, Totp::uri($secret, self::ISSUER, $account->email() ?? $account->username()->value));
    }

    /** @throws LoginRejected */
    public function complete(string $personId, #[\SensitiveParameter] string $code, string $clientKey): OfficeSecondFactorResult
    {
        $now = $this->clock->now();
        $this->throttle->consume($clientKey, $now);
        $account = $this->accounts->findByPersonId($personId) ?? throw LoginRejected::secondFactorExpired();
        $account->assertCanSignIn($now);

        $confirmed = $this->factors->findConfirmedTotp($personId);
        $method = null;
        $newCodes = [];
        if ($confirmed !== null && !$confirmed->isReadable($this->box)) {
            // Only the recovery codes still work; the admin resets the second factor
            $this->logger->error('Access: TOTP key cannot be decrypted, TOTP_ENCRYPTION_KEY changed?', ['person' => $personId, 'second_factor' => $confirmed->id()]);
        }
        if ($confirmed !== null) {
            if ($confirmed->verify($this->box, $code, $now)) {
                $method = 'totp';
            } elseif (RecoveryCode::looksLikeRecoveryCode($code)) {
                foreach ($this->recoveryCodes->findOpen($personId) as $recovery) {
                    if ($recovery->matches($code)) {
                        $recovery->use($now);
                        $method = 'recovery_code';
                        break;
                    }
                }
            }
        } else {
            $pending = $this->factors->findUnconfirmed($personId)[0] ?? throw LoginRejected::secondFactorExpired();
            if ($pending->verify($this->box, $code, $now)) {
                $method = 'totp';
                $newCodes = $this->replaceRecoveryCodes($personId, $now);
                $this->signIns->record($personId, SignInLog::OFFICE, SignInLog::SECOND_FACTOR_SET_UP, ['second_factor' => 'totp']);
            }
        }

        if ($method === null) {
            $rejection = $account->recordFailedAttempt($now, code: true);
            $this->unitOfWork->commit();
            $this->logger->notice('Access: wrong second factor code', ['person' => $personId, 'reason' => $rejection->reason->value]);
            $this->signIns->record($personId, SignInLog::OFFICE, SignInLog::SECOND_FACTOR_FAILED, ['reason' => $rejection->reason->value]);

            throw $rejection;
        }

        $account->recordSuccessfulSignIn($now);
        $key = OfficeSessionKey::generate();
        $session = OfficeSession::start($key, $personId, $now, $now);
        $this->sessions->add($session);
        $this->unitOfWork->commit();
        $this->logger->info('Access: signed in at the office', ['person' => $personId, 'session' => $session->id(), 'second_factor' => $method]);
        $this->signIns->record($personId, SignInLog::OFFICE, SignInLog::SIGNED_IN, ['second_factor' => $method, 'session' => $session->id()]);

        return new OfficeSecondFactorResult(new OfficeSignIn($personId, $key, $session->endsAt()), $newCodes);
    }

    /** @return list<string> */
    private function replaceRecoveryCodes(string $personId, \DateTimeImmutable $now): array
    {
        foreach ($this->recoveryCodes->findOpen($personId) as $old) {
            $old->revoke($now);
        }
        $plain = [];
        for ($i = 0; $i < RecoveryCode::COUNT; ++$i) {
            [$code, $text] = RecoveryCode::generate(Uuid::v7()->toRfc4122(), $personId, $now);
            $this->recoveryCodes->add($code);
            $plain[] = $text;
        }

        return $plain;
    }
}
