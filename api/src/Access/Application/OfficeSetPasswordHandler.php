<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\LoginRejected;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Completes the registration with the letter at the office: own password, account active. The second factor is
 * set up next (OfficeSecondFactor), then the office session starts. No device is registered; the phone is linked
 * later when the person signs in there with the new password.
 */
final readonly class OfficeSetPasswordHandler
{
    public function __construct(
        private RegistrationCompleter $registration,
        private OfficeSecondFactor $secondFactor,
        private UnitOfWork $unitOfWork,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /** @throws LoginRejected */
    public function handle(SetPasswordCommand $command): SecondFactorChallenge
    {
        if ($command->ticket->channel !== RegistrationChannel::Office) {
            throw LoginRejected::registrationExpired();
        }
        $now = $this->clock->now();
        $account = $this->registration->complete($command->ticket, $command->newPassword, $now);
        $challenge = $this->secondFactor->begin($account, $now);
        $this->unitOfWork->commit();
        $this->logger->info('Access: registered at the office, second factor next', ['person' => $account->personId()]);

        return $challenge;
    }
}
