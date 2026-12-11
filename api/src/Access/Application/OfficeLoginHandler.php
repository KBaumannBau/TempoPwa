<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\LoginRejected;
use App\Access\Domain\OfficeSession;
use App\Access\Domain\OfficeSessionKey;
use App\Access\Domain\OfficeSessionRepository;
use App\Authorization\Application\AccessDecider;
use App\Authorization\Application\ActorFactory;
use App\Authorization\Domain\Permission;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * Sign-in at an office computer with the same account and password as on the phone (ADR 0005).
 * Starts a short office session and leaves the phone (Device) alone.
 *
 * The one-time password from the letter works here as on the phone for persons with an office role: the person sets
 * the own password first (OfficeSetPasswordHandler). Field workers without an office role register on the phone.
 *
 * Still open (ADR 0005): e-mail as login name, second factor, office roles only for the own password as well.
 */
final readonly class OfficeLoginHandler
{
    private const DEVICE_LABEL = 'Office';

    public function __construct(
        private CredentialChecker $credentials,
        private OfficeSessionRepository $sessions,
        private ActorFactory $actors,
        private AccessDecider $decider,
        private UnitOfWork $unitOfWork,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /** @throws LoginRejected */
    public function handle(string $username, #[\SensitiveParameter] string $password, string $clientKey): OfficeLoginResult
    {
        $now = $this->clock->now();
        $checked = $this->credentials->check($username, $password, $clientKey, $now);
        $personId = $checked->account->personId();

        if ($checked->invitation !== null) {
            // The correct one-time password counts as a successful attempt in both cases
            $this->unitOfWork->commit();
            // Office roles only (rights table, office.use); field workers register on the phone
            if (!$this->decider->can($this->actors->forPerson($personId), Permission::OfficeUse)) {
                throw LoginRejected::registerOnPhone();
            }
            $this->logger->info('Access: one-time password accepted at the office', ['person' => $personId]);

            return OfficeLoginResult::passwordChangeRequired($personId, new RegistrationTicket(
                $checked->invitation->id(), $checked->account->language(), self::DEVICE_LABEL, RegistrationChannel::Office,
            ));
        }

        $key = OfficeSessionKey::generate();
        $session = OfficeSession::start($key, $personId, $now);
        $this->sessions->add($session);
        $this->unitOfWork->commit();
        $this->logger->info('Access: signed in at the office', ['person' => $personId, 'session' => $session->id()]);

        return OfficeLoginResult::signedIn(new OfficeSignIn($personId, $key, $session->endsAt()));
    }
}
