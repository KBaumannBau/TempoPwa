<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\LoginRejected;
use App\Authorization\Application\AccessDecider;
use App\Authorization\Application\ActorFactory;
use App\Authorization\Domain\Permission;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Sign-in at an office computer (ADR 0005): e-mail (or personnel number) and the same password as on the phone,
 * then the second factor (OfficeSecondFactor). Only persons with the right office.use (docs/rights.md).
 * The phone (Device) stays signed in.
 *
 * The one-time password from the letter works here as on the phone for persons with office.use: the person sets the
 * own password first (OfficeSetPasswordHandler), then the second factor. Others register on the phone.
 */
final readonly class OfficeLoginHandler
{
    private const DEVICE_LABEL = 'Office';

    public function __construct(
        private CredentialChecker $credentials,
        private ActorFactory $actors,
        private AccessDecider $decider,
        private OfficeSecondFactor $secondFactor,
        private UnitOfWork $unitOfWork,
        private SignInLog $signIns,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /** @throws LoginRejected */
    public function handle(string $login, #[\SensitiveParameter] string $password, string $clientKey): OfficeLoginResult
    {
        $now = $this->clock->now();
        $checked = $this->credentials->check($login, $password, $clientKey, $now, SignInLog::OFFICE, allowEmail: true, completeSignIn: false);
        $personId = $checked->account->personId();
        $permitted = $this->decider->can($this->actors->forPerson($personId), Permission::OfficeUse);

        if ($checked->invitation !== null) {
            // The correct one-time password counts as a successful attempt in both cases
            $this->unitOfWork->commit();
            if (!$permitted) {
                $this->signIns->record($personId, SignInLog::OFFICE, SignInLog::FAILED, ['reason' => 'register_on_phone']);

                throw LoginRejected::registerOnPhone();
            }
            $this->logger->info('Access: one-time password accepted at the office', ['person' => $personId]);

            return OfficeLoginResult::passwordChangeRequired($personId, new RegistrationTicket(
                $checked->invitation->id(), $checked->account->language(), self::DEVICE_LABEL, RegistrationChannel::Office,
            ));
        }

        if (!$permitted) {
            $this->unitOfWork->commit();
            $this->signIns->record($personId, SignInLog::OFFICE, SignInLog::FAILED, ['reason' => 'office_not_permitted']);

            throw LoginRejected::officeNotPermitted();
        }

        $challenge = $this->secondFactor->begin($checked->account, $now);
        $this->unitOfWork->commit();
        $this->logger->info('Access: password accepted at the office, second factor next', ['person' => $personId, 'setup' => $challenge->isSetup()]);

        return OfficeLoginResult::secondFactorRequired($challenge);
    }
}
