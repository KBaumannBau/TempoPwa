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
 * Sign-in at an office computer with the same account and password as on the phone (ADR 0005).
 * Starts a short office session and leaves the phone (Device) alone.
 *
 * Still open (ADR 0005): e-mail as login name, second factor, office roles only, first registration in the office.
 */
final readonly class OfficeLoginHandler
{
    public function __construct(
        private CredentialChecker $credentials,
        private OfficeSessionRepository $sessions,
        private UnitOfWork $unitOfWork,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
    }

    /** @throws LoginRejected */
    public function handle(string $username, #[\SensitiveParameter] string $password, string $clientKey): OfficeSignIn
    {
        $now = $this->clock->now();
        $checked = $this->credentials->check($username, $password, $clientKey, $now);
        if ($checked->isOneTimePassword()) {
            // The correct one-time password counts as a successful attempt; registration happens on the phone
            $this->unitOfWork->commit();

            throw LoginRejected::registerOnPhone();
        }

        $key = OfficeSessionKey::generate();
        $session = OfficeSession::start($key, $checked->account->personId(), $now);
        $this->sessions->add($session);
        $this->unitOfWork->commit();
        $this->logger->info('Access: signed in at the office', ['person' => $session->personId(), 'session' => $session->id()]);

        return new OfficeSignIn($session->personId(), $key, $session->endsAt());
    }
}
