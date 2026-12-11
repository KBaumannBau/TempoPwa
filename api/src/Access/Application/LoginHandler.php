<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\LoginRejected;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Sign-in on the phone with username and either the own password or the one-time password from the letter.
 * The office signs in with OfficeLoginHandler and never registers a device.
 */
final readonly class LoginHandler
{
    public function __construct(
        private CredentialChecker $credentials,
        private DeviceRegistrar $devices,
        private UnitOfWork $unitOfWork,
        private SignInLog $signIns,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /** @throws LoginRejected */
    public function handle(LoginCommand $command): LoginResult
    {
        $now = $this->clock->now();
        $checked = $this->credentials->check($command->username, $command->password, $command->clientKey, $now);
        $personId = $checked->account->personId();

        if ($checked->invitation !== null) {
            $this->unitOfWork->commit();
            $this->logger->info('Access: one-time password accepted', ['person' => $personId]);

            return LoginResult::passwordChangeRequired($personId, $checked->invitation->id(), $command->language, $command->deviceLabel);
        }

        $key = $this->devices->register($personId, $command->deviceLabel, $now);
        $this->unitOfWork->commit();
        $this->logger->info('Access: signed in', ['person' => $personId, 'device' => $key->deviceId]);
        $this->signIns->record($personId, SignInLog::MOBILE, SignInLog::SIGNED_IN, ['device' => $key->deviceId]);

        return LoginResult::signedIn($personId, $key);
    }
}
