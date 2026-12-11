<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Access\Api\Resource\AccountView;
use App\Access\Api\Resource\OfficeSessionView;
use App\Access\Application\ProfileReader;
use App\Access\Domain\OfficeSession;
use App\Access\Infrastructure\Security\CurrentOfficeSession;

/**
 * @implements ProviderInterface<OfficeSessionView>
 */
final readonly class OfficeMeProvider implements ProviderInterface
{
    public function __construct(private CurrentOfficeSession $currentSession, private ProfileReader $profiles)
    {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): OfficeSessionView
    {
        $user = $this->currentSession->require();

        return new OfficeSessionView(
            AccountView::fromProfile($this->profiles->forPerson($user->personId)),
            $user->endsAt->setTimezone(new \DateTimeZone('UTC'))->format(\DATE_ATOM),
            OfficeSession::IDLE_TIMEOUT_SECONDS,
        );
    }
}
