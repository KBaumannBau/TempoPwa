<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\LoginRejected;
use Psr\Clock\ClockInterface;

/** Completes the registration with the letter on the phone: own password, account active, phone signed in. */
final readonly class SetPasswordHandler
{
    public function __construct(
        private RegistrationCompleter $registration,
        private DeviceRegistrar $devices,
        private UnitOfWork $unitOfWork,
        private ClockInterface $clock,
    ) {
    }

    /** @throws LoginRejected */
    public function handle(SetPasswordCommand $command): LoginResult
    {
        if ($command->ticket->channel !== RegistrationChannel::Phone) {
            throw LoginRejected::registrationExpired();
        }
        $now = $this->clock->now();
        $account = $this->registration->complete($command->ticket, $command->newPassword, $now);
        $key = $this->devices->register($account->personId(), $command->ticket->deviceLabel, $now);
        $this->unitOfWork->commit();

        return LoginResult::signedIn($account->personId(), $key);
    }
}
