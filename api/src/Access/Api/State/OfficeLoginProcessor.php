<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\Resource\OfficeLoginRequest;
use App\Access\Api\Resource\OfficeSessionView;
use App\Access\Application\OfficeLoginHandler;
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
        private AccountViewFactory $accounts,
        private OfficeSecondFactorViews $secondFactor,
        private AuthCookies $cookies,
        private RegistrationTicketCodec $tickets,
        private RequestStack $requests,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeSessionView
    {
        $result = $this->login->handle($data->login, $data->password, $this->requests->getMainRequest()?->getClientIp() ?? 'unknown');

        if ($result->registration !== null) {
            $this->cookies->issueOfficeRegistration($this->tickets->encode($result->registration), RegistrationTicketCodec::TTL_SECONDS);

            return OfficeSessionView::passwordChangeRequired($this->accounts->forPerson($result->personId));
        }

        \assert($result->challenge !== null);

        return $this->secondFactor->challenge($result->challenge);
    }
}
