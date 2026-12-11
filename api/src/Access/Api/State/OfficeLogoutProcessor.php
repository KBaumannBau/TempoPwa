<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Application\OfficeSignOutHandler;
use App\Access\Infrastructure\Http\AuthCookies;
use App\Access\Infrastructure\Security\CurrentOfficeSession;

/**
 * @implements ProcessorInterface<null, null>
 */
final readonly class OfficeLogoutProcessor implements ProcessorInterface
{
    public function __construct(
        private CurrentOfficeSession $currentSession,
        private OfficeSignOutHandler $signOut,
        private AuthCookies $cookies,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $this->signOut->handle($this->currentSession->require()->sessionId);
        $this->cookies->expireOffice();

        return null;
    }
}
