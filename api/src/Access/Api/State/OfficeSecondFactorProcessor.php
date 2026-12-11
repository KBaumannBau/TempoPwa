<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\Resource\OfficeSessionView;
use App\Access\Api\Resource\SecondFactorRequest;
use App\Access\Application\OfficeSecondFactor;
use App\Access\Domain\LoginRejected;
use App\Access\Domain\OfficeSession;
use App\Access\Infrastructure\Http\AuthCookies;
use App\Access\Infrastructure\Security\SecondFactorTicketCodec;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @implements ProcessorInterface<SecondFactorRequest, OfficeSessionView>
 */
final readonly class OfficeSecondFactorProcessor implements ProcessorInterface
{
    public function __construct(
        private OfficeSecondFactor $secondFactor,
        private AccountViewFactory $accounts,
        private AuthCookies $cookies,
        private SecondFactorTicketCodec $tickets,
        private RequestStack $requests,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeSessionView
    {
        $personId = $this->tickets->decode($this->cookies->officeSecondFactorToken()) ?? throw LoginRejected::secondFactorExpired();
        $result = $this->secondFactor->complete($personId, $data->code, $this->requests->getMainRequest()?->getClientIp() ?? 'unknown');
        \assert($result->signIn->key !== null);
        $this->cookies->issueOffice($result->signIn->key);
        $this->cookies->expireOfficeSecondFactor();

        return OfficeSessionView::session($this->accounts->forPerson($personId), $result->signIn->endsAt, OfficeSession::IDLE_TIMEOUT_SECONDS, $result->recoveryCodes);
    }
}
