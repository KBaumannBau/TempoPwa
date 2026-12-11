<?php

declare(strict_types=1);

namespace App\Access\Application;

use App\Access\Domain\OfficeSessionRepository;
use Psr\Clock\ClockInterface;

/** Ends the office session on this computer. The phone stays signed in. */
final readonly class OfficeSignOutHandler
{
    public function __construct(
        private OfficeSessionRepository $sessions,
        private UnitOfWork $unitOfWork,
        private SignInLog $signIns,
        private ClockInterface $clock,
    ) {
    }

    public function handle(string $sessionId): void
    {
        $session = $this->sessions->find($sessionId);
        if ($session === null || !$session->isOpen()) {
            return;
        }
        $session->signOut($this->clock->now());
        $this->unitOfWork->commit();
        $this->signIns->record($session->personId(), SignInLog::OFFICE, SignInLog::SIGNED_OUT, ['session' => $session->id()]);
    }
}
