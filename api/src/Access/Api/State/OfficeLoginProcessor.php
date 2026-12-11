<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\Resource\AccountView;
use App\Access\Api\Resource\OfficeLoginRequest;
use App\Access\Api\Resource\OfficeSessionView;
use App\Access\Application\OfficeLoginHandler;
use App\Access\Application\ProfileReader;
use App\Access\Domain\OfficeSession;
use App\Access\Infrastructure\Http\AuthCookies;
use App\Access\Infrastructure\Security\RegistrationTicketCodec;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @implements ProcessorInterface<OfficeLoginRequest, OfficeSessionView>
 */
final readonly class OfficeLoginProcessor implements ProcessorInterface
{
    public function __construct(
        private OfficeLoginHandler $login,
        private ProfileReader $profiles,
        private AuthCookies $cookies,
        private RegistrationTicketCodec $tickets,
        private RequestStack $requests,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeSessionView
    {
        \assert($data instanceof OfficeLoginRequest);

        $result = $this->login->handle($data->username, $data->password, $this->requests->getMainRequest()?->getClientIp() ?? 'unknown');
        $account = AccountView::fromProfile($this->profiles->forPerson($result->personId));

        if ($result->registration !== null) {
            $this->cookies->issueOfficeRegistration($this->tickets->encode($result->registration), RegistrationTicketCodec::TTL_SECONDS);

            return OfficeSessionView::passwordChangeRequired($account);
        }

        $signIn = $result->signIn;
        \assert($signIn !== null && $signIn->key !== null);
        $this->cookies->issueOffice($signIn->key);
        $this->cookies->expireOfficeRegistration();

        return OfficeSessionView::session($account, $signIn->endsAt, OfficeSession::IDLE_TIMEOUT_SECONDS);
    }
}
