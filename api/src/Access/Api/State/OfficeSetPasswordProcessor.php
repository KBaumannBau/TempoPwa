<?php

declare(strict_types=1);

namespace App\Access\Api\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Access\Api\Resource\AccountView;
use App\Access\Api\Resource\OfficeSessionView;
use App\Access\Api\Resource\PasswordRequest;
use App\Access\Application\OfficeSetPasswordHandler;
use App\Access\Application\ProfileReader;
use App\Access\Application\SetPasswordCommand;
use App\Access\Domain\LoginRejected;
use App\Access\Domain\OfficeSession;
use App\Access\Infrastructure\Http\AuthCookies;
use App\Access\Infrastructure\Security\RegistrationTicketCodec;

/**
 * @implements ProcessorInterface<PasswordRequest, OfficeSessionView>
 */
final readonly class OfficeSetPasswordProcessor implements ProcessorInterface
{
    public function __construct(
        private OfficeSetPasswordHandler $setPassword,
        private ProfileReader $profiles,
        private AuthCookies $cookies,
        private RegistrationTicketCodec $tickets,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): OfficeSessionView
    {
        \assert($data instanceof PasswordRequest);

        $ticket = $this->tickets->decode($this->cookies->officeRegistrationToken()) ?? throw LoginRejected::registrationExpired();
        $signIn = $this->setPassword->handle(new SetPasswordCommand($ticket, $data->newPassword));
        \assert($signIn->key !== null);
        $this->cookies->issueOffice($signIn->key);
        $this->cookies->expireOfficeRegistration();

        return OfficeSessionView::session(AccountView::fromProfile($this->profiles->forPerson($signIn->personId)), $signIn->endsAt, OfficeSession::IDLE_TIMEOUT_SECONDS);
    }
}
