<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Access\Api\Resource\OfficeSessionView;
use App\Access\Domain\OfficeSession;
use App\Access\Infrastructure\Security\CurrentOfficeSession;

/**
 * @implements ProviderInterface<OfficeSessionView>
 */
final readonly class OfficeMeProvider implements ProviderInterface
{
    public function __construct(private CurrentOfficeSession $currentSession, private AccountViewFactory $accounts)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): OfficeSessionView
    {
        $user = $this->currentSession->require();

        return OfficeSessionView::session($this->accounts->forPerson($user->personId), $user->endsAt, OfficeSession::IDLE_TIMEOUT_SECONDS);
    }
}
