<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\LoginRejected;
use App\Access\Domain\OfficeSession;
use App\Access\Domain\OfficeSessionKey;
use App\Access\Domain\OfficeSessionRepository;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Completes the registration with the letter at the office: own password, account active, office session started.
 * No device is registered; the phone is linked later when the person signs in there with the new password.
 */
final readonly class OfficeSetPasswordHandler
{
    public function __construct(
        private RegistrationCompleter $registration,
        private OfficeSessionRepository $sessions,
        private UnitOfWork $unitOfWork,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /** @throws LoginRejected */
    public function handle(SetPasswordCommand $command): OfficeSignIn
    {
        if ($command->ticket->channel !== RegistrationChannel::Office) {
            throw LoginRejected::registrationExpired();
        }
        $now = $this->clock->now();
        $account = $this->registration->complete($command->ticket, $command->newPassword, $now);

        $key = OfficeSessionKey::generate();
        $session = OfficeSession::start($key, $account->personId(), $now);
        $this->sessions->add($session);
        $this->unitOfWork->commit();
        $this->logger->info('Access: registered at the office', ['person' => $session->personId(), 'session' => $session->id()]);

        return new OfficeSignIn($session->personId(), $key, $session->endsAt());
    }
}
