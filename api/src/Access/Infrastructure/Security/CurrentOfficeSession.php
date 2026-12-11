<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Security;

use App\Access\Domain\LoginRejected;
use App\Access\Domain\RejectionReason;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/** Gives office operations the signed-in office session or rejects with a precise code. */
final readonly class CurrentOfficeSession
{
    public function __construct(private Security $security, private RequestStack $requests)
    {
    }

    /** @throws LoginRejected */
    public function require(): AuthenticatedOfficeUser
    {
        $user = $this->security->getUser();
        if ($user instanceof AuthenticatedOfficeUser) {
            return $user;
        }

        throw match ($this->requests->getCurrentRequest()?->attributes->get(DeviceCookieAuthenticator::REJECTION_ATTRIBUTE)) {
            RejectionReason::OfficeSessionExpired => LoginRejected::officeSessionExpired(),
            RejectionReason::AccountLocked => LoginRejected::accountLocked(),
            default => LoginRejected::unauthenticated(),
        };
    }
}
