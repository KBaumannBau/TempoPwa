<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\AccountRepository;
use App\Access\Domain\AccountStatus;
use App\Access\Domain\LoginRejected;
use App\Access\Domain\OfficeSessionKey;
use App\Access\Domain\OfficeSessionRepository;
use Psr\Clock\ClockInterface;

/** Checks the office session on every office request: idle timeout, maximum duration, locked account. */
final readonly class VerifyOfficeSessionHandler
{
    public function __construct(
        private OfficeSessionRepository $sessions,
        private AccountRepository $accounts,
        private UnitOfWork $unitOfWork,
        private SignInLog $signIns,
        private ClockInterface $clock,
    ) {
    }

    /** @throws LoginRejected */
    public function handle(OfficeSessionKey $key): OfficeSignIn
    {
        $now = $this->clock->now();
        $session = $this->sessions->find($key->sessionId);
        if ($session === null || !$session->matches($key) || !$session->isOpen()) {
            throw LoginRejected::officeSessionExpired();
        }
        if ($session->endIfStale($now)) {
            $this->unitOfWork->commit();
            $this->signIns->record($session->personId(), SignInLog::OFFICE, SignInLog::SESSION_ENDED, ['reason' => $session->endReason()?->value, 'session' => $session->id()]);

            throw LoginRejected::officeSessionExpired();
        }
        $account = $this->accounts->findByPersonId($session->personId());
        if ($account === null || $account->status() === AccountStatus::Locked) {
            throw LoginRejected::accountLocked();
        }

        if ($session->touch($now)) {
            $this->unitOfWork->commit();
        }

        return new OfficeSignIn($session->personId(), null, $session->endsAt(), $session->id());
    }
}
