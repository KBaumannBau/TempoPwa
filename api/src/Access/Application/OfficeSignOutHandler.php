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
        private ClockInterface $clock,
    ) {
    }

    public function handle(string $sessionId): void
    {
        $this->sessions->find($sessionId)?->signOut($this->clock->now());
        $this->unitOfWork->commit();
    }
}
