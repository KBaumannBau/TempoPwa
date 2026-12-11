<?php

declare(strict_types=1);

namespace App\Access\Infrastructure\Security;

use App\Access\Application\VerifyOfficeSessionHandler;
use App\Access\Domain\LoginRejected;
use App\Access\Domain\OfficeSessionKey;
use App\Access\Domain\RejectionReason;
use App\Access\Infrastructure\Http\AuthCookies;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

/**
 * Authenticates office operations (/api/office/…) by the cookie tempo_office. The phone cookie is not used there,
 * so a browser that holds both never mixes them up (DeviceCookieAuthenticator skips these paths).
 * Like the device check, a rejected cookie does not block public operations (office sign-in).
 */
final class OfficeSessionAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly VerifyOfficeSessionHandler $verifySession,
        private readonly AuthCookies $cookies,
    ) {
    }

    public static function isOfficePath(Request $request): bool
    {
        $path = $request->getPathInfo();

        return $path === AuthCookies::OFFICE_PATH || str_starts_with($path, AuthCookies::OFFICE_PATH.'/');
    }

    public function supports(Request $request): ?bool
    {
        return self::isOfficePath($request) && $this->cookies->officeToken($request) !== null;
    }

    public function authenticate(Request $request): Passport
    {
        $key = OfficeSessionKey::fromToken((string) $this->cookies->officeToken($request))
            ?? throw new CustomUserMessageAuthenticationException(RejectionReason::OfficeSessionExpired->value);
        try {
            $session = $this->verifySession->handle($key);
        } catch (LoginRejected $e) {
            throw new CustomUserMessageAuthenticationException($e->reason->value, previous: $e);
        }

        return new SelfValidatingPassport(new UserBadge(
            $session->personId,
            static fn (): AuthenticatedOfficeUser => new AuthenticatedOfficeUser($session->personId, (string) $session->sessionId, $session->endsAt),
        ));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $reason = RejectionReason::tryFrom($exception->getMessageKey()) ?? RejectionReason::OfficeSessionExpired;
        $request->attributes->set(DeviceCookieAuthenticator::REJECTION_ATTRIBUTE, $reason);
        if ($reason === RejectionReason::OfficeSessionExpired) {
            $this->cookies->expireOffice();
        }

        return null;
    }
}
